<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Organization\Enums\EchelonLevel;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use Database\Seeders\DatasetSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DataHubModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $dinsosUser;

    private User $disdikUser;

    private User $diskominfoUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
        ]);

        $this->dinsosUser = $this->createOrganizationUser('Dinas Sosial');
        $this->disdikUser = $this->createOrganizationUser('Dinas Pendidikan dan Kebudayaan');
        $this->diskominfoUser = $this->createOrganizationUser('Dinas Komunikasi dan Informatika');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dataset_seeder_creates_three_traceable_datasets_from_multiple_opds(): void
    {
        $this->seed(DatasetSeeder::class);

        $this->assertDatabaseCount('datasets', 3);
        $this->assertDatabaseHas('datasets', [
            'name' => 'Angka Kemiskinan',
            'legal_basis' => 'Perpres No. 39 Tahun 2019 tentang Satu Data Indonesia',
            'is_assumption' => true,
        ]);
        $this->assertDatabaseHas('datasets', [
            'name' => 'Jumlah Sekolah',
            'producer_name' => 'Dinas Pendidikan dan Kebudayaan',
        ]);
        $this->assertDatabaseHas('datasets', [
            'producer_name' => 'Dinas Sosial',
        ]);
        $this->assertGreaterThan(1, DB::table('datasets')->distinct('organization_id')->count('organization_id'));
    }

    public function test_opd_can_submit_a_dataset_and_add_a_record_with_audit_and_time_travel_sla(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00'));

        $this->actingAs($this->dinsosUser)
            ->post('/opd/datasets', [
                'name' => 'Data Kemiskinan Kecamatan (Simulasi)',
                'description' => 'Data sintetis untuk uji alur Satu Data.',
            ])
            ->assertRedirect('/opd/datasets');

        $dataset = DB::table('datasets')
            ->where('name', 'Data Kemiskinan Kecamatan (Simulasi)')
            ->firstOrFail();

        $this->assertSame((string) $this->dinsosUser->position->organization_id, (string) $dataset->organization_id);
        $this->assertSame('submitted', $dataset->status);
        $this->assertSame('Dinas Sosial', $dataset->producer_name);
        $this->assertSame('Perpres No. 39 Tahun 2019 tentang Satu Data Indonesia', $dataset->legal_basis);
        $this->assertSame(1, $dataset->is_assumption);
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->dinsosUser->id,
            'action' => 'data_hub.dataset_submitted',
        ]);

        $this->actingAs($this->dinsosUser)
            ->post("/opd/datasets/{$dataset->id}/records", [
                'year' => 2026,
                'value' => 1250,
                'unit' => 'rumah tangga',
                'notes' => 'Angka simulasi.',
            ])
            ->assertRedirect('/opd/datasets');

        $this->assertDatabaseHas('dataset_records', [
            'dataset_id' => $dataset->id,
            'year' => 2026,
            'value' => 1250,
            'unit' => 'rumah tangga',
            'overdue' => false,
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->dinsosUser->id,
            'action' => 'data_hub.record_added',
        ]);

        $this->actingAs($this->dinsosUser)
            ->post('/simulator/time-travel', ['days' => 24])
            ->assertRedirect();

        $this->assertDatabaseHas('dataset_records', [
            'dataset_id' => $dataset->id,
            'year' => 2026,
            'overdue' => true,
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'data_hub.record_overdue',
        ]);
    }

    public function test_opd_can_only_see_and_add_records_to_its_own_datasets(): void
    {
        $this->actingAs($this->dinsosUser)
            ->post('/opd/datasets', [
                'name' => 'Dataset Internal Dinsos',
                'description' => 'Dataset sintetis milik Dinsos.',
            ])
            ->assertRedirect('/opd/datasets');

        $datasetId = DB::table('datasets')->where('name', 'Dataset Internal Dinsos')->value('id');

        $this->actingAs($this->disdikUser)
            ->get('/opd/datasets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Opd/Datasets/Index')
                ->has('datasets', 0)
            );

        $this->actingAs($this->disdikUser)
            ->post("/opd/datasets/{$datasetId}/records", [
                'year' => 2026,
                'value' => 1,
                'unit' => 'unit',
            ])
            ->assertNotFound();
    }

    public function test_only_diskominfo_can_verify_and_publish_a_submitted_dataset_with_audit_logs(): void
    {
        $this->actingAs($this->dinsosUser)
            ->post('/opd/datasets', [
                'name' => 'Dataset untuk Verifikasi',
                'description' => 'Dataset sintetis untuk alur verifikasi.',
            ])
            ->assertRedirect('/opd/datasets');

        $datasetId = DB::table('datasets')->where('name', 'Dataset untuk Verifikasi')->value('id');

        $this->actingAs($this->disdikUser)
            ->post("/admin/datasets/{$datasetId}/verify")
            ->assertForbidden();

        $this->actingAs($this->diskominfoUser)
            ->post("/admin/datasets/{$datasetId}/verify")
            ->assertRedirect('/admin/datasets');

        $this->assertDatabaseHas('datasets', [
            'id' => $datasetId,
            'status' => 'verified',
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->diskominfoUser->id,
            'action' => 'data_hub.dataset_verified',
        ]);

        $this->actingAs($this->diskominfoUser)
            ->post("/admin/datasets/{$datasetId}/publish")
            ->assertRedirect('/admin/datasets');

        $this->assertDatabaseHas('datasets', [
            'id' => $datasetId,
            'status' => 'published',
        ]);
        $this->assertNotNull(DB::table('datasets')->where('id', $datasetId)->value('published_at'));
        $this->assertDatabaseHas('system_audit_logs', [
            'user_id' => $this->diskominfoUser->id,
            'action' => 'data_hub.dataset_published',
        ]);
    }

    public function test_publishing_requires_a_verified_dataset(): void
    {
        $this->actingAs($this->dinsosUser)
            ->post('/opd/datasets', [
                'name' => 'Dataset Belum Diverifikasi',
                'description' => 'Dataset sintetis yang belum diverifikasi.',
            ])
            ->assertRedirect('/opd/datasets');

        $datasetId = DB::table('datasets')->where('name', 'Dataset Belum Diverifikasi')->value('id');

        $this->actingAs($this->diskominfoUser)
            ->post("/admin/datasets/{$datasetId}/publish")
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('datasets', [
            'id' => $datasetId,
            'status' => 'submitted',
            'published_at' => null,
        ]);
    }

    public function test_opd_and_walidata_pages_render_their_dataset_lists(): void
    {
        $this->seed(DatasetSeeder::class);

        $this->actingAs($this->dinsosUser)
            ->get('/opd/datasets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Opd/Datasets/Index')
                ->has('datasets', 1)
                ->where('auth.user.is_data_hub_admin', false)
            );

        $this->actingAs($this->diskominfoUser)
            ->get('/admin/datasets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Datasets/Index')
                ->has('datasets', 3)
                ->has('statuses')
                ->where('auth.user.is_data_hub_admin', true)
            );

        $this->actingAs($this->disdikUser)
            ->get('/admin/datasets')
            ->assertForbidden();

        $this->actingAs($this->diskominfoUser)
            ->get('/admin/datasets?status=verified')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeStatus', 'verified')
                ->has('datasets', 1)
                ->where('datasets.0.status', 'verified')
            );
    }

    private function createOrganizationUser(string $organizationName): User
    {
        $organization = Organization::query()->where('name', $organizationName)->firstOrFail();
        $position = Position::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'title' => 'Kepala Dinas',
                'echelon' => EchelonLevel::II_B,
            ],
            [
                'legal_basis' => 'Perda No. 6 Tahun 2024 Pasal 11',
                'source_document' => 'Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024',
                'is_assumption' => false,
            ],
        );

        return User::factory()->create(['position_id' => $position->id]);
    }
}
