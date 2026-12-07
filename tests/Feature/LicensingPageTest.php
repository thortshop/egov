<?php

namespace Tests\Feature;

use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LicensingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_licensing_index_renders_services_with_traceability_via_inertia(): void
    {
        $this->seed([
            OrganizationSeeder::class,
            LicensingSeeder::class,
        ]);

        $response = $this->get('/licensing');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Licensing/Index')
            ->has('services', 3)
            ->has('services.0', fn (Assert $service) => $service
                ->where('name', 'Izin Mendirikan Bangunan (PBG)')
                ->where('is_active', true)
                ->where('is_assumption', true)
                ->where('organization_name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')
                ->hasAll(['id', 'description', 'legal_basis', 'source_document'])
                ->has('requirements', 3)
                ->has('workflow_steps', 5)
            )
            ->has('services.1', fn (Assert $service) => $service
                ->where('name', 'Izin Usaha Mikro')
                ->where('is_active', true)
                ->where('is_assumption', true)
                ->where('organization_name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')
                ->hasAll(['id', 'description', 'legal_basis', 'source_document'])
                ->has('requirements', 2)
                ->has('workflow_steps', 3)
            )
            ->has('services.2', fn (Assert $service) => $service
                ->where('name', 'Perekaman KTP-el')
                ->where('is_active', true)
                ->where('is_assumption', true)
                ->where('organization_name', 'Dinas Kependudukan dan Pencatatan Sipil')
                ->hasAll(['id', 'description', 'legal_basis', 'source_document'])
                ->has('requirements', 2)
                ->has('workflow_steps', 1)
            )
        );
    }
}
