<?php

namespace Tests\Feature;

use Database\Seeders\OrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizationPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizations_index_renders_60_opd_with_legal_basis_via_inertia(): void
    {
        $this->seed(OrganizationSeeder::class);

        $response = $this->get('/organizations');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Organizations/Index')
            ->has('organizations', 60)
            ->has('organizations.0', fn (Assert $item) => $item
                ->hasAll(['id', 'name', 'type', 'eselon_type', 'legal_basis', 'source_document', 'is_assumption'])
            )
        );
    }
}
