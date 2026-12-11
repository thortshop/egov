<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use App\Modules\System\Models\SystemAuditLog;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\MarriageSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarriageModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $otherWarga;

    private User $petugas;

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
    }

    public function test_marriage_seeder_creates_two_synthetic_traceable_applications_idempotently(): void
    {
        $this->seed(MarriageSeeder::class);
        $this->seed(MarriageSeeder::class);

        $this->assertDatabaseCount('marriage_applications', 2);
        $this->assertDatabaseHas('marriage_applications', [
            'legal_basis' => 'UU No. 1 Tahun 1974 tentang Perkawinan & PMA No. 20 Tahun 2019',
            'source_document' => 'UU No. 1 Tahun 1974 tentang Perkawinan; PMA No. 20 Tahun 2019',
            'is_assumption' => true,
        ]);
        $this->assertNotEmpty(DB::table('marriage_applications')->value('assumption_note'));
        $this->assertSame(
            2,
            DB::table('marriage_applications')->distinct()->count('citizen_id'),
        );
    }

    public function test_citizen_can_apply_and_only_sees_their_own_marriage_applications(): void
    {
        $payload = $this->applicationPayload();
        $otherCitizenId = Citizen::query()->where('nik', $this->otherWarga->nik)->value('id');

        $this->actingAs($this->warga)
            ->post('/citizen/marriages', [
                ...$payload,
                'citizen_id' => $otherCitizenId,
                'status' => 'completed',
                'legal_basis' => 'Dasar palsu',
            ])
            ->assertRedirect('/citizen/marriages');

        $citizenId = Citizen::query()->where('nik', $this->warga->nik)->value('id');
        $this->assertDatabaseHas('marriage_applications', [
            'citizen_id' => $citizenId,
            'groom_name' => $payload['groom_name'],
            'bride_name' => $payload['bride_name'],
            'status' => 'waiting_for_n1_n4',
            'legal_basis' => 'UU No. 1 Tahun 1974 tentang Perkawinan & PMA No. 20 Tahun 2019',
            'is_assumption' => true,
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->warga->id,
            'action' => 'marriage.created',
        ]);

        $this->actingAs($this->otherWarga)
            ->post('/citizen/marriages', [
                ...$payload,
                'groom_name' => 'Andi Wijaya (Fiktif)',
                'bride_name' => 'Rina Lestari (Fiktif)',
            ])
            ->assertRedirect('/citizen/marriages');

        $this->actingAs($this->warga)
            ->get('/citizen/marriages')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citizen/Marriages/Index')
                ->has('marriages', 1)
                ->where('marriages.0.groom_name', $payload['groom_name'])
                ->has('statuses')
            );
    }

    public function test_marriage_pages_are_restricted_to_their_intended_roles(): void
    {
        $this->actingAs($this->warga)
            ->get('/citizen/marriages')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citizen/Marriages/Index')
                ->has('marriages')
            );

        $this->actingAs($this->warga)
            ->get('/admin/marriages')
            ->assertForbidden();

        $this->actingAs($this->petugas)
            ->get('/admin/marriages')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Marriages/Index')
                ->has('marriages')
                ->has('statuses')
            );
    }

    public function test_petugas_verifies_documents_and_registers_kua_with_audit_logs(): void
    {
        $this->actingAs($this->warga)
            ->post('/citizen/marriages', $this->applicationPayload())
            ->assertRedirect('/citizen/marriages');

        $marriageId = DB::table('marriage_applications')->value('id');

        $this->actingAs($this->warga)
            ->post("/admin/marriages/{$marriageId}/verify-docs")
            ->assertForbidden();

        $this->actingAs($this->petugas)
            ->post("/admin/marriages/{$marriageId}/register-kua", [
                'wedding_date' => now()->addWeek()->toDateString(),
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(1, SystemAuditLog::query()->count());

        $this->actingAs($this->petugas)
            ->post("/admin/marriages/{$marriageId}/verify-docs")
            ->assertRedirect('/admin/marriages');

        $application = DB::table('marriage_applications')->where('id', $marriageId)->firstOrFail();
        $this->assertSame('registered_kua', $application->status);
        $this->assertNotNull($application->documents_verified_at);
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->petugas->id,
            'action' => 'marriage.documents_verified',
        ]);
        $verificationLog = SystemAuditLog::query()
            ->where('action', 'marriage.documents_verified')
            ->firstOrFail();
        $this->assertSame('waiting_for_n1_n4', $verificationLog->old_values['status']);
        $this->assertSame('registered_kua', $verificationLog->new_values['status']);
        $this->assertNull($verificationLog->old_values['documents_verified_at']);
        $this->assertNotNull($verificationLog->new_values['documents_verified_at']);

        $weddingDate = now()->addWeek()->toDateString();
        $this->actingAs($this->petugas)
            ->post("/admin/marriages/{$marriageId}/register-kua", [
                'wedding_date' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('wedding_date');

        $this->actingAs($this->petugas)
            ->post("/admin/marriages/{$marriageId}/register-kua", [
                'wedding_date' => $weddingDate,
            ])
            ->assertRedirect('/admin/marriages');

        $this->assertDatabaseHas('marriage_applications', [
            'id' => $marriageId,
            'status' => 'completed',
        ]);
        $this->assertSame(
            $weddingDate,
            MarriageApplication::query()->findOrFail($marriageId)->wedding_date?->toDateString(),
        );
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->petugas->id,
            'action' => 'marriage.kua_registered',
        ]);
        $registrationLog = SystemAuditLog::query()
            ->where('action', 'marriage.kua_registered')
            ->firstOrFail();
        $this->assertSame('registered_kua', $registrationLog->old_values['status']);
        $this->assertNull($registrationLog->old_values['wedding_date']);
        $this->assertSame('completed', $registrationLog->new_values['status']);
        $this->assertSame($weddingDate, $registrationLog->new_values['wedding_date']);

        $this->actingAs($this->petugas)
            ->post("/admin/marriages/{$marriageId}/verify-docs")
            ->assertSessionHasErrors('status');
    }

    /**
     * @return array{groom_name: string, bride_name: string, dowry_amount: int}
     */
    private function applicationPayload(): array
    {
        return [
            'groom_name' => 'Budi Santoso (Fiktif)',
            'bride_name' => 'Dewi Anggraini (Fiktif)',
            'dowry_amount' => 1500000,
        ];
    }
}
