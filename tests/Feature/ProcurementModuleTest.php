<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Organization\Models\Organization;
use App\Modules\Procurement\Models\ProcurementBid;
use App\Modules\Procurement\Models\ProcurementPackage;
use App\Modules\Procurement\Models\Vendor;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Database\Seeders\ProcurementSeeder;
use Database\Seeders\VendorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProcurementModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
        ]);

        $this->petugas = $this->createPetugasUser();
    }

    public function test_vendor_and_procurement_seeders_create_synthetic_records_with_legal_traceability(): void
    {
        $this->seed([
            VendorSeeder::class,
            ProcurementSeeder::class,
        ]);

        $this->assertDatabaseCount('vendors', 3);
        $this->assertDatabaseCount('procurement_packages', 1);
        $this->assertDatabaseHas('procurement_packages', [
            'name' => 'Pengadaan Perangkat Komputer (Simulasi)',
            'legal_basis' => 'Perpres No. 46 Tahun 2025 Pasal 42',
            'source_document' => config('procurement.source_document'),
            'is_assumption' => true,
        ]);
        $this->assertDatabaseHas('vendors', [
            'name' => 'CV Vendor Simulasi Satu',
            'npwp' => '00.000.000.0-000.001',
            'is_assumption' => true,
        ]);
    }

    public function test_petugas_can_create_a_package_only_when_hps_does_not_exceed_the_budget(): void
    {
        $organization = Organization::query()->firstOrFail();

        $this->actingAs($this->petugas)
            ->post('/admin/procurements', [
                'organization_id' => $organization->id,
                'name' => 'Pengadaan Meja Simulasi',
                'pagu_anggaran' => 100000000,
                'hps' => 90000000,
                'kak' => 'Spesifikasi meja untuk simulasi pengadaan.',
            ])
            ->assertRedirect('/admin/procurements');

        $this->assertDatabaseHas('procurement_packages', [
            'name' => 'Pengadaan Meja Simulasi',
            'pagu_anggaran' => 100000000,
            'hps' => 90000000,
            'legal_basis' => 'Perpres No. 46 Tahun 2025 Pasal 42',
            'is_assumption' => true,
            'assumption_note' => config('procurement.package_assumption_note'),
        ]);

        $this->actingAs($this->petugas)
            ->postJson('/admin/procurements', [
                'organization_id' => $organization->id,
                'name' => 'Pengadaan Tidak Valid',
                'pagu_anggaran' => 100000000,
                'hps' => 100000001,
                'kak' => 'Spesifikasi tidak valid.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hps');
    }

    public function test_vendor_can_view_open_packages_and_only_submit_under_its_own_identity(): void
    {
        $this->seed(VendorSeeder::class);
        $package = $this->createOpenPackage();
        $vendor = Vendor::query()->where('name', 'CV Vendor Simulasi Satu')->firstOrFail();
        $vendorUser = User::query()->findOrFail($vendor->user_id);
        $otherVendor = Vendor::query()->where('id', '!=', $vendor->id)->firstOrFail();

        $this->actingAs($vendorUser)
            ->get('/vendor/procurements')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/Procurements/Index')
                ->has('packages', 1)
                ->where('packages.0.id', $package->id)
                ->where('vendor.name', $vendor->name)
                ->where('auth.user.is_vendor', true)
            );

        $this->actingAs($vendorUser)
            ->post("/vendor/procurements/{$package->id}/bids", [
                'offered_price' => 85000000,
                'vendor_id' => $otherVendor->id,
            ])
            ->assertRedirect('/vendor/procurements');

        $this->assertDatabaseHas('procurement_bids', [
            'package_id' => $package->id,
            'vendor_id' => $vendor->id,
            'offered_price' => 85000000,
            'is_valid' => true,
        ]);
        $this->assertDatabaseMissing('procurement_bids', [
            'package_id' => $package->id,
            'vendor_id' => $otherVendor->id,
        ]);
    }

    public function test_bid_above_hps_is_recorded_as_invalid(): void
    {
        $this->seed(VendorSeeder::class);
        $package = $this->createOpenPackage();
        $vendor = Vendor::query()->where('name', 'CV Vendor Simulasi Satu')->firstOrFail();

        $this->actingAs(User::query()->findOrFail($vendor->user_id))
            ->post('/vendor/procurements/'.$package->id.'/bids', [
                'offered_price' => $package->hps + 1,
            ])
            ->assertRedirect('/vendor/procurements');

        $bid = ProcurementBid::query()->firstOrFail();
        $this->assertFalse($bid->is_valid);
        $this->assertNull($bid->fraud_flag);
    }

    public function test_bid_equal_to_hps_is_valid(): void
    {
        $this->seed(VendorSeeder::class);
        $package = $this->createOpenPackage();
        $vendor = Vendor::query()->where('name', 'CV Vendor Simulasi Satu')->firstOrFail();

        $this->actingAs(User::query()->findOrFail($vendor->user_id))
            ->post("/vendor/procurements/{$package->id}/bids", [
                'offered_price' => (int) $package->hps,
            ])
            ->assertRedirect('/vendor/procurements');

        $this->assertDatabaseHas('procurement_bids', [
            'package_id' => $package->id,
            'vendor_id' => $vendor->id,
            'offered_price' => $package->hps,
            'is_valid' => true,
        ]);
    }

    public function test_changing_specifications_after_tender_opens_is_recorded_in_the_immutable_audit_log(): void
    {
        $this->seed(VendorSeeder::class);
        $package = $this->createOpenPackage();
        $vendor = Vendor::query()->where('name', 'CV Vendor Simulasi Satu')->firstOrFail();

        $this->actingAs(User::query()->findOrFail($vendor->user_id))
            ->post("/vendor/procurements/{$package->id}/bids", ['offered_price' => 85000000])
            ->assertRedirect('/vendor/procurements');

        $this->actingAs($this->petugas)
            ->patch("/admin/procurements/{$package->id}/specifications", [
                'kak' => 'Spesifikasi baru setelah tender dibuka.',
            ])
            ->assertRedirect('/admin/procurements');

        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->petugas->id,
            'action' => 'procurement.specifications_changed_after_open',
            'description' => 'Spesifikasi Diubah Saat Tender Berjalan',
        ]);

        $log = DB::table('system_audit_logs')
            ->where('action', 'procurement.specifications_changed_after_open')
            ->firstOrFail();
        $this->assertSame(
            'Spesifikasi lama untuk simulasi.',
            json_decode($log->old_values, true, flags: JSON_THROW_ON_ERROR)['kak']
        );
        $this->assertSame(
            'Spesifikasi baru setelah tender dibuka.',
            json_decode($log->new_values, true, flags: JSON_THROW_ON_ERROR)['kak']
        );
        $this->assertDatabaseHas('procurement_bids', [
            'package_id' => $package->id,
            'vendor_id' => $vendor->id,
            'fraud_flag' => 'Spesifikasi Diubah Saat Tender Berjalan',
        ]);

        $this->actingAs(User::query()->findOrFail($vendor->user_id))
            ->post("/vendor/procurements/{$package->id}/bids", ['offered_price' => 84000000])
            ->assertRedirect('/vendor/procurements');

        $this->assertDatabaseHas('procurement_bids', [
            'package_id' => $package->id,
            'vendor_id' => $vendor->id,
            'fraud_flag' => 'Spesifikasi Diubah Saat Tender Berjalan',
        ]);
    }

    public function test_bids_submitted_after_an_open_package_specification_change_receive_the_anomaly_flag(): void
    {
        $this->seed(VendorSeeder::class);
        $package = $this->createOpenPackage();

        $this->actingAs($this->petugas)
            ->patch("/admin/procurements/{$package->id}/specifications", [
                'kak' => 'Spesifikasi berubah sebelum vendor mengajukan penawaran.',
            ])
            ->assertRedirect('/admin/procurements');

        $vendor = Vendor::query()->where('name', 'CV Vendor Simulasi Satu')->firstOrFail();
        $this->actingAs(User::query()->findOrFail($vendor->user_id))
            ->post("/vendor/procurements/{$package->id}/bids", ['offered_price' => 84000000])
            ->assertRedirect('/vendor/procurements');

        $this->assertDatabaseHas('procurement_bids', [
            'package_id' => $package->id,
            'vendor_id' => $vendor->id,
            'fraud_flag' => 'Spesifikasi Diubah Saat Tender Berjalan',
        ]);
    }

    public function test_package_status_follows_the_configured_tender_cycle_and_requires_a_valid_winner(): void
    {
        $this->seed(VendorSeeder::class);
        $package = $this->createOpenPackage();
        $vendor = Vendor::query()->where('name', 'CV Vendor Simulasi Satu')->firstOrFail();

        $this->actingAs($this->petugas)
            ->patch("/admin/procurements/{$package->id}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('winner_vendor_id');

        $this->actingAs(User::query()->findOrFail($vendor->user_id))
            ->post("/vendor/procurements/{$package->id}/bids", ['offered_price' => 85000000])
            ->assertRedirect('/vendor/procurements');

        $otherVendor = Vendor::query()->where('id', '!=', $vendor->id)->firstOrFail();
        $this->actingAs(User::query()->findOrFail($otherVendor->user_id))
            ->post("/vendor/procurements/{$package->id}/bids", [
                'offered_price' => (int) $package->hps + 1,
            ])
            ->assertRedirect('/vendor/procurements');

        $this->actingAs($this->petugas)
            ->patch("/admin/procurements/{$package->id}/status", ['status' => 'evaluating'])
            ->assertRedirect('/admin/procurements');

        $this->actingAs($this->petugas)
            ->patch("/admin/procurements/{$package->id}/status", [
                'status' => 'completed',
                'winner_vendor_id' => $otherVendor->id,
            ])
            ->assertSessionHasErrors('winner_vendor_id');

        $this->actingAs($this->petugas)
            ->patch("/admin/procurements/{$package->id}/status", [
                'status' => 'completed',
                'winner_vendor_id' => $vendor->id,
            ])
            ->assertRedirect('/admin/procurements');

        $this->assertDatabaseHas('procurement_packages', [
            'id' => $package->id,
            'status' => 'completed',
            'winner_vendor_id' => $vendor->id,
        ]);
    }

    public function test_admin_procurement_page_is_restricted_to_petugas(): void
    {
        $this->seed(VendorSeeder::class);
        $vendor = Vendor::query()->where('name', 'CV Vendor Simulasi Satu')->firstOrFail();

        $this->actingAs($this->petugas)
            ->get('/admin/procurements')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Procurements/Index')
                ->has('packages')
                ->has('organizations')
            );

        $this->actingAs($this->createWargaUser())
            ->get('/admin/procurements')
            ->assertForbidden();

        $this->actingAs(User::query()->findOrFail($vendor->user_id))
            ->get('/admin/procurements')
            ->assertForbidden();

        $this->actingAs($this->petugas)
            ->get('/vendor/procurements')
            ->assertForbidden();
    }

    private function createOpenPackage(): ProcurementPackage
    {
        $this->actingAs($this->petugas)
            ->post('/admin/procurements', [
                'organization_id' => Organization::query()->firstOrFail()->id,
                'name' => 'Pengadaan Uji Berjalan',
                'pagu_anggaran' => 100000000,
                'hps' => 90000000,
                'kak' => 'Spesifikasi lama untuk simulasi.',
            ])
            ->assertRedirect('/admin/procurements');

        $package = ProcurementPackage::query()
            ->where('name', 'Pengadaan Uji Berjalan')
            ->firstOrFail();

        $this->actingAs($this->petugas)
            ->patch("/admin/procurements/{$package->id}/status", ['status' => 'open'])
            ->assertRedirect('/admin/procurements');

        return $package->refresh();
    }
}
