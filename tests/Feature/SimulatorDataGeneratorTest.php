<?php

namespace Tests\Feature;

use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Population\Models\Citizen;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulatorDataGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_generate_fifty_applications_with_valid_citizens_and_audit_logs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $validNiks = Citizen::query()->pluck('nik')->all();

        $response = $this->actingAs($this->createPetugasUser())
            ->post('/simulator/generate-data');

        $response->assertRedirect();
        $this->assertDatabaseCount('applications', 50);

        $applications = Application::query()->with('logs')->get();
        $this->assertCount(50, $applications);

        foreach ($applications as $application) {
            $this->assertContains($application->nik, $validNiks);
            $this->assertContains($application->status, [
                ApplicationStatus::SUBMITTED,
                ApplicationStatus::APPROVED,
                ApplicationStatus::REJECTED,
            ]);
            $this->assertNotNull($application->submitted_at);

            if ($application->status === ApplicationStatus::SUBMITTED) {
                $this->assertNull($application->completed_at);
                $this->assertCount(0, $application->logs);

                continue;
            }

            $this->assertNotNull($application->completed_at);
            $this->assertCount(1, $application->logs);
            $this->assertSame(
                $application->status === ApplicationStatus::APPROVED
                    ? ApplicationAction::APPROVE
                    : ApplicationAction::REJECT,
                $application->logs->first()->action
            );
        }
    }

    public function test_warga_cannot_generate_simulation_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->actingAs($this->createWargaUser())
            ->post('/simulator/generate-data')
            ->assertForbidden();

        $this->assertDatabaseCount('applications', 0);
    }
}
