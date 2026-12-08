<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use App\Modules\System\Models\SystemAuditLog;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ComplaintModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $otherWarga;

    private User $petugas;

    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
        ]);

        $citizens = Citizen::query()->orderBy('nik')->get();
        $this->warga = User::factory()->create([
            'nik' => $citizens[0]->nik,
            'position_id' => null,
        ]);
        $this->otherWarga = User::factory()->create([
            'nik' => $citizens[1]->nik,
            'position_id' => null,
        ]);
        $this->petugas = User::factory()->create([
            'position_id' => Position::query()->firstOrFail()->id,
        ]);
        $this->organization = Organization::query()->firstOrFail();
    }

    public function test_complaint_seeder_creates_two_synthetic_traceable_complaints_idempotently(): void
    {
        $this->seed('Database\\Seeders\\ComplaintSeeder');
        $this->seed('Database\\Seeders\\ComplaintSeeder');

        $this->assertDatabaseCount('complaints', 2);
        $this->assertSame(
            2,
            DB::table('complaints')->distinct()->count('citizen_id'),
        );
        $this->assertDatabaseHas('complaints', [
            'legal_basis' => 'Perpres No. 76 Tahun 2013 tentang Pengelolaan Pengaduan Pelayanan Publik',
            'is_assumption' => true,
        ]);
    }

    public function test_citizen_can_submit_a_complaint_and_only_sees_their_own_records(): void
    {
        $payload = $this->complaintPayload();

        $this->actingAs($this->warga)
            ->post('/citizen/complaints', $payload)
            ->assertRedirect('/citizen/complaints');

        $this->assertDatabaseHas('complaints', [
            'citizen_id' => Citizen::query()->where('nik', $this->warga->nik)->value('id'),
            'organization_id' => $this->organization->id,
            'title' => $payload['title'],
            'status' => 'open',
            'legal_basis' => 'Perpres No. 76 Tahun 2013 tentang Pengelolaan Pengaduan Pelayanan Publik',
            'is_assumption' => true,
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->warga->id,
            'action' => 'complaint.created',
        ]);

        $this->actingAs($this->otherWarga)
            ->post('/citizen/complaints', [
                ...$payload,
                'title' => 'Lampu jalan mati dekat balai desa',
            ])
            ->assertRedirect('/citizen/complaints');

        $this->actingAs($this->warga)
            ->get('/citizen/complaints')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citizen/Complaints/Index')
                ->has('complaints', 1)
                ->where('complaints.0.title', $payload['title'])
                ->has('organizations')
            );
    }

    public function test_citizen_complaint_page_is_available_and_admin_page_requires_petugas(): void
    {
        $this->actingAs($this->warga)
            ->get('/citizen/complaints')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citizen/Complaints/Index')
                ->has('complaints')
                ->has('organizations')
            );

        $this->actingAs($this->warga)
            ->get('/admin/complaints')
            ->assertForbidden();

        $this->actingAs($this->petugas)
            ->get('/admin/complaints')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Complaints/Index')
                ->has('complaints')
            );
    }

    public function test_petugas_can_record_follow_up_and_resolve_a_complaint_with_audit_logs(): void
    {
        $this->submitComplaint();
        $complaintId = DB::table('complaints')->value('id');

        $this->actingAs($this->petugas)
            ->post("/admin/complaints/{$complaintId}/respond", [
                'status' => 'in_progress',
                'response_notes' => 'Laporan diteruskan ke unit terkait untuk pemeriksaan.',
            ])
            ->assertRedirect('/admin/complaints');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaintId,
            'status' => 'in_progress',
            'response_notes' => 'Laporan diteruskan ke unit terkait untuk pemeriksaan.',
            'resolved_at' => null,
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->petugas->id,
            'action' => 'complaint.responded',
        ]);
        $firstResponseLog = SystemAuditLog::query()
            ->where('action', 'complaint.responded')
            ->firstOrFail();
        $this->assertSame('open', $firstResponseLog->old_values['status']);
        $this->assertNull($firstResponseLog->old_values['response_notes']);

        $this->actingAs($this->petugas)
            ->post("/admin/complaints/{$complaintId}/respond", [
                'status' => 'resolved',
                'response_notes' => 'Perbaikan telah selesai dan laporan ditutup.',
            ])
            ->assertRedirect('/admin/complaints');

        $complaint = DB::table('complaints')->where('id', $complaintId)->first();
        $this->assertSame('resolved', $complaint->status);
        $this->assertNotNull($complaint->resolved_at);
        $this->assertSame(2, SystemAuditLog::query()->where('action', 'complaint.responded')->count());

        $this->actingAs($this->petugas)
            ->post("/admin/complaints/{$complaintId}/respond", [
                'status' => 'in_progress',
                'response_notes' => 'Pengaduan selesai tidak dapat dibuka kembali.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaintId,
            'status' => 'resolved',
        ]);
        $this->assertSame(2, SystemAuditLog::query()->where('action', 'complaint.responded')->count());
    }

    public function test_citizen_cannot_respond_and_petugas_cannot_use_unsupported_status(): void
    {
        $this->submitComplaint();
        $complaintId = DB::table('complaints')->value('id');

        $this->actingAs($this->otherWarga)
            ->post("/admin/complaints/{$complaintId}/respond", [
                'status' => 'resolved',
                'response_notes' => 'Catatan sintetis.',
            ])
            ->assertForbidden();

        $this->actingAs($this->petugas)
            ->post("/admin/complaints/{$complaintId}/respond", [
                'status' => 'rejected',
                'response_notes' => 'Status ini tidak didukung oleh aksi tindak lanjut.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('complaints', [
            'id' => $complaintId,
            'status' => 'open',
        ]);
    }

    /**
     * @return array{organization_id: string, title: string, description: string, category: string}
     */
    private function complaintPayload(): array
    {
        return [
            'organization_id' => $this->organization->id,
            'title' => 'Jalan lingkungan rusak dekat taman',
            'description' => 'Permukaan jalan berlubang di ruas simulasi Jalan Melati.',
            'category' => 'Infrastruktur',
        ];
    }

    private function submitComplaint(): void
    {
        $this->actingAs($this->warga)
            ->post('/citizen/complaints', $this->complaintPayload())
            ->assertRedirect('/citizen/complaints');
    }
}
