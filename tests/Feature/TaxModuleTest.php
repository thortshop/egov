<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Organization\Enums\EchelonLevel;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Database\Seeders\TaxSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TaxModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    private User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
        ]);

        $organization = Organization::query()
            ->where('name', 'Badan Pengelolaan Pendapatan Daerah')
            ->firstOrFail();
        $position = Position::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'title' => 'Kepala Badan',
                'echelon' => EchelonLevel::II_B,
            ],
            [
                'legal_basis' => 'Perda No. 6 Tahun 2024 Pasal 11',
                'source_document' => 'Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024',
                'is_assumption' => false,
            ],
        );
        $this->petugas = User::factory()->create(['position_id' => $position->id]);
        $this->warga = User::factory()->create([
            'nik' => '3201010000000001',
            'position_id' => null,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tax_seeder_creates_synthetic_objects_and_three_traceable_bills(): void
    {
        $this->seed(TaxSeeder::class);

        $this->assertDatabaseCount('tax_objects', 3);
        $this->assertDatabaseCount('tax_bills', 3);
        $this->assertDatabaseHas('tax_bills', [
            'legal_basis' => 'UU No. 1 Tahun 2022 tentang HKPD',
            'is_assumption' => true,
        ]);
        $this->assertDatabaseHas('tax_bills', ['status' => 'paid']);
        $this->assertDatabaseHas('tax_bills', ['status' => 'unpaid']);
        $this->assertSame(2, DB::table('tax_bills')->where('status', 'unpaid')->count());
    }

    public function test_bapenda_can_issue_a_traceable_bill_for_a_tax_object(): void
    {
        $this->seed(TaxSeeder::class);
        $taxObjectId = DB::table('tax_objects')->value('id');

        $this->actingAs($this->petugas)
            ->post('/admin/taxes/bills', [
                'tax_object_id' => $taxObjectId,
                'amount' => 275000,
                'due_date' => '2027-01-31',
            ])
            ->assertRedirect('/admin/taxes');

        $this->assertDatabaseHas('tax_bills', [
            'tax_object_id' => $taxObjectId,
            'amount' => 275000,
            'status' => 'unpaid',
            'legal_basis' => 'UU No. 1 Tahun 2022 tentang HKPD',
            'source_document' => 'Undang-Undang Nomor 1 Tahun 2022 tentang Hubungan Keuangan antara Pemerintah Pusat dan Pemerintahan Daerah',
            'is_assumption' => true,
        ]);
        $this->assertSame(
            '2027-01-31',
            Carbon::parse((string) DB::table('tax_bills')->where('amount', 275000)->value('due_date'))->toDateString(),
        );
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'tax.bill_issued',
            'user_id' => $this->petugas->id,
        ]);
    }

    public function test_bapenda_issued_bill_is_overdue_when_simulation_date_is_after_its_due_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00'));
        $this->seed(TaxSeeder::class);
        $taxObjectId = DB::table('tax_objects')->value('id');

        $this->actingAs($this->petugas)
            ->post('/simulator/time-travel', ['days' => 2])
            ->assertRedirect();

        $this->actingAs($this->petugas)
            ->post('/admin/taxes/bills', [
                'tax_object_id' => $taxObjectId,
                'amount' => 275000,
                'due_date' => '2026-12-09',
            ])
            ->assertRedirect('/admin/taxes');

        $this->assertDatabaseHas('tax_bills', [
            'tax_object_id' => $taxObjectId,
            'amount' => 275000,
            'status' => 'overdue',
        ]);
    }

    public function test_citizen_sees_and_pays_only_their_own_tax_bill(): void
    {
        $this->seed(TaxSeeder::class);
        $citizen = Citizen::query()->where('nik', $this->warga->nik)->firstOrFail();
        $ownBillId = DB::table('tax_bills')
            ->join('tax_objects', 'tax_objects.id', '=', 'tax_bills.tax_object_id')
            ->where('tax_objects.citizen_id', $citizen->id)
            ->where('tax_bills.status', 'unpaid')
            ->value('tax_bills.id');
        $otherBillId = DB::table('tax_bills')
            ->join('tax_objects', 'tax_objects.id', '=', 'tax_bills.tax_object_id')
            ->where('tax_objects.citizen_id', '!=', $citizen->id)
            ->where('tax_bills.status', 'unpaid')
            ->value('tax_bills.id');

        $this->actingAs($this->warga)
            ->get('/citizen/taxes')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Citizen/Taxes/Index')
                ->has('bills', 1)
                ->where('bills.0.id', $ownBillId)
            );

        $this->actingAs($this->warga)
            ->post("/citizen/taxes/{$otherBillId}/pay")
            ->assertNotFound();

        $this->actingAs($this->warga)
            ->post("/citizen/taxes/{$ownBillId}/pay")
            ->assertRedirect('/citizen/taxes');

        $this->assertDatabaseHas('tax_bills', [
            'id' => $ownBillId,
            'status' => 'paid',
        ]);
        $this->assertNotNull(DB::table('tax_bills')->where('id', $ownBillId)->value('paid_at'));
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'tax.bill_paid',
            'user_id' => $this->warga->id,
        ]);
    }

    public function test_admin_tax_dashboard_shows_objects_revenue_and_overdue_bills(): void
    {
        $this->seed(TaxSeeder::class);
        DB::table('tax_bills')
            ->where('status', 'unpaid')
            ->limit(1)
            ->update(['status' => 'overdue']);

        $this->actingAs($this->petugas)
            ->get('/admin/taxes')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Taxes/Index')
                ->where('auth.user.is_bapenda', true)
                ->has('taxObjects', 3)
                ->has('overdueBills', 1)
                ->where('totalRevenue', DB::table('tax_bills')->where('status', 'paid')->sum('amount'))
            );
    }

    public function test_time_travel_marks_unpaid_bills_overdue_after_their_due_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00'));
        $this->seed(TaxSeeder::class);

        $billId = DB::table('tax_bills')->where('status', 'unpaid')->value('id');
        DB::table('tax_bills')->where('id', $billId)->update([
            'due_date' => '2026-12-09',
        ]);

        $this->actingAs($this->petugas)
            ->post('/simulator/time-travel', ['days' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('tax_bills', [
            'id' => $billId,
            'status' => 'unpaid',
        ]);

        $this->actingAs($this->petugas)
            ->post('/simulator/time-travel', ['days' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('tax_bills', [
            'id' => $billId,
            'status' => 'overdue',
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'tax.bill_overdue',
            'user_id' => $this->petugas->id,
        ]);
    }

    public function test_tax_management_is_restricted_to_bapenda_officers(): void
    {
        $nonBapendaPetugas = $this->createPetugasUser();

        $this->actingAs($nonBapendaPetugas)
            ->get('/admin/taxes')
            ->assertForbidden();

        $this->actingAs($nonBapendaPetugas)
            ->post('/admin/taxes/bills', [
                'tax_object_id' => 1,
                'amount' => 100000,
                'due_date' => '2027-01-31',
            ])
            ->assertForbidden();
    }
}
