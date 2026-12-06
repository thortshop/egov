<?php

namespace Tests\Feature;

use App\Modules\Organization\Enums\EselonType;
use App\Modules\Organization\Enums\OrganizationType;
use App\Modules\Organization\Models\Organization;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrganizationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_seeder_populates_all_60_kuningan_opd_with_legal_basis(): void
    {
        $this->seed(OrganizationSeeder::class);

        $this->assertDatabaseCount('organizations', 60);

        $this->assertSame(2, Organization::where('type', OrganizationType::SEKRETARIAT->value)->count());
        $this->assertSame(1, Organization::where('type', OrganizationType::INSPEKTORAT->value)->count());
        $this->assertSame(20, Organization::where('type', OrganizationType::DINAS->value)->count());
        $this->assertSame(5, Organization::where('type', OrganizationType::BADAN->value)->count());
        $this->assertSame(32, Organization::where('type', OrganizationType::KECAMATAN->value)->count());

        $disdik = Organization::where('name', 'Dinas Pendidikan dan Kebudayaan')->first();
        $this->assertNotNull($disdik);
        $this->assertTrue(Str::isUuid($disdik->id));
        $this->assertSame(OrganizationType::DINAS, $disdik->type);
        $this->assertSame(EselonType::TIPE_A, $disdik->eselon_type);
        $this->assertSame('Perda No. 6 Tahun 2024 Pasal 4 ayat (1)', $disdik->legal_basis);
        $this->assertSame('Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024', $disdik->source_document);
        $this->assertFalse($disdik->is_assumption);
    }

    public function test_organization_seeder_is_idempotent(): void
    {
        $this->seed(OrganizationSeeder::class);
        $this->seed(OrganizationSeeder::class);

        $this->assertDatabaseCount('organizations', 60);
    }
}
