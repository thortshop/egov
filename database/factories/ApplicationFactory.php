<?php

namespace Database\Factories;

use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $citizen = Citizen::query()->inRandomOrder()->firstOrFail();
        $service = Service::query()->inRandomOrder()->firstOrFail();
        $status = $this->faker->randomElement([
            ApplicationStatus::SUBMITTED,
            ApplicationStatus::APPROVED,
            ApplicationStatus::REJECTED,
        ]);
        $submittedAt = Carbon::instance($this->faker->dateTimeBetween('-90 days', '-3 days'));

        return [
            'service_id' => $service->id,
            'nik' => $citizen->nik,
            'applicant_name' => $this->faker->name().' (Fiktif)',
            'status' => $status,
            'submitted_at' => $submittedAt,
            'completed_at' => $status === ApplicationStatus::SUBMITTED
                ? null
                : $submittedAt->copy()->addHours($this->faker->numberBetween(2, 72)),
        ];
    }

    /**
     * Record the corresponding audit event for completed applications.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Application $application): void {
            if ($application->status === ApplicationStatus::SUBMITTED) {
                return;
            }

            $workflowStep = WorkflowStep::query()
                ->where('service_id', $application->service_id)
                ->inRandomOrder()
                ->firstOrFail();
            $actor = Position::query()->inRandomOrder()->firstOrFail();
            $action = $application->status === ApplicationStatus::APPROVED
                ? ApplicationAction::APPROVE
                : ApplicationAction::REJECT;

            ApplicationLog::query()->create([
                'application_id' => $application->id,
                'workflow_step_id' => $workflowStep->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'notes' => $action === ApplicationAction::APPROVE
                    ? 'Permohonan disetujui (data simulasi).'
                    : 'Permohonan ditolak (data simulasi).',
            ]);
        });
    }
}
