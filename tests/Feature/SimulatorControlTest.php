<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Licensing\Services\SimulatorClock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SimulatorControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_reset_simulation_data_time_and_workflow_configuration(): void
    {
        $this->seed(DatabaseSeeder::class);
        $petugas = $this->createPetugasUser();
        $service = Service::query()
            ->where('name', 'Izin Mendirikan Bangunan (PBG)')
            ->firstOrFail();
        $workflowStep = $service->workflowSteps()
            ->where('name', 'Verifikasi Teknis Tata Ruang')
            ->firstOrFail();
        $requirement = $service->requirements()->firstOrFail();
        $applicationId = (string) Str::uuid();
        $now = now();

        DB::table('applications')->insert([
            'id' => $applicationId,
            'service_id' => $service->id,
            'applicant_name' => 'Pemohon Simulasi',
            'status' => 'submitted',
            'submitted_at' => $now,
            'completed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('application_documents')->insert([
            'id' => (string) Str::uuid(),
            'application_id' => $applicationId,
            'service_requirement_id' => $requirement->id,
            'file_path' => 'simulation/sample.pdf',
            'is_verified' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('application_logs')->insert([
            'id' => (string) Str::uuid(),
            'application_id' => $applicationId,
            'workflow_step_id' => $workflowStep->id,
            'actor_id' => $petugas->position_id,
            'action' => 'submitted',
            'notes' => 'Log simulasi',
            'created_at' => $now,
        ]);
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'simulation',
            'notifiable_type' => User::class,
            'notifiable_id' => $petugas->id,
            'data' => json_encode(['message' => 'Notifikasi simulasi'], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('system_audit_logs')->insert([
            'user_id' => $petugas->id,
            'action' => 'simulation.test',
            'description' => 'Audit simulasi',
            'old_values' => null,
            'new_values' => null,
            'created_at' => $now,
        ]);

        $workflowStep->update(['sla_hours' => 999]);
        DB::table('workflow_steps')->insert([
            'id' => (string) Str::uuid(),
            'service_id' => $service->id,
            'step_order' => 999,
            'name' => 'Langkah Kustom',
            'role_required' => 'Petugas',
            'sla_hours' => 1,
            'legal_basis' => null,
            'source_document' => null,
            'is_assumption' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $masterDataCounts = [
            'users' => DB::table('users')->count(),
            'organizations' => DB::table('organizations')->count(),
            'positions' => DB::table('positions')->count(),
            'citizens' => DB::table('citizens')->count(),
        ];

        $response = $this->actingAs($petugas)
            ->withSession([SimulatorClock::SESSION_KEY => '2020-01-01T00:00:00+00:00'])
            ->post('/simulator/reset', ['confirmation' => 'RESET']);

        $response->assertRedirect();
        $response->assertSessionMissing(SimulatorClock::SESSION_KEY);

        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseCount('application_documents', 0);
        $this->assertDatabaseCount('application_logs', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('system_audit_logs', 0);
        $this->assertSame(
            72,
            WorkflowStep::query()->where('name', 'Verifikasi Teknis Tata Ruang')->value('sla_hours')
        );
        $this->assertDatabaseMissing('workflow_steps', ['name' => 'Langkah Kustom']);

        foreach ($masterDataCounts as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
    }

    public function test_reset_requires_exact_confirmation_text(): void
    {
        $this->seed(DatabaseSeeder::class);
        $petugas = $this->createPetugasUser();
        $service = Service::query()->firstOrFail();
        $now = now();

        DB::table('applications')->insert([
            'id' => (string) Str::uuid(),
            'service_id' => $service->id,
            'applicant_name' => 'Pemohon Simulasi',
            'status' => 'submitted',
            'submitted_at' => $now,
            'completed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($petugas)
            ->from('/admin/simulator')
            ->post('/simulator/reset', ['confirmation' => 'reset'])
            ->assertSessionHasErrors('confirmation');

        $this->assertDatabaseCount('applications', 1);
    }

    public function test_simulator_control_page_shows_current_date_and_application_count_only_to_petugas(): void
    {
        $this->seed(DatabaseSeeder::class);
        $petugas = $this->createPetugasUser();
        $service = Service::query()->firstOrFail();
        $this->travelTo(Carbon::parse('2026-01-15 12:00:00'));

        DB::table('applications')->insert([
            'id' => (string) Str::uuid(),
            'service_id' => $service->id,
            'applicant_name' => 'Pemohon Simulasi',
            'status' => 'submitted',
            'submitted_at' => now(),
            'completed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($petugas)
            ->get('/admin/simulator')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Simulator/Index')
                ->where('simulationDate.formatted', '2026-01-15 12:00')
                ->where('simulationDate.is_simulated', false)
                ->where('applicationCount', 1)
            );

        $this->actingAs($this->createWargaUser())
            ->get('/admin/simulator')
            ->assertForbidden();
    }
}
