<?php

namespace App\Modules\Licensing\Actions;

use App\Models\User;
use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Organization\Models\Position;
use App\Notifications\ApplicationStatusUpdated;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Memproses keputusan petugas (Approve/Reject) terhadap permohonan dan mencatat audit trail.
 */
class ProcessApplicationAction
{
    /**
     * Perbarui status permohonan dan catat entri ApplicationLog baru.
     */
    public function execute(
        Application $application,
        ApplicationAction $action,
        ?string $actorId = null,
        ?string $notes = null,
    ): Application {
        $nextStatus = match ($action) {
            ApplicationAction::APPROVE => ApplicationStatus::APPROVED,
            ApplicationAction::REJECT => ApplicationStatus::REJECTED,
            default => throw new InvalidArgumentException("Aksi [{$action->value}] tidak didukung pada pemrosesan keputusan akhir."),
        };

        return DB::transaction(function () use ($application, $action, $nextStatus, $actorId, $notes): Application {
            $application->loadMissing([
                'service.workflowSteps' => static fn ($query) => $query->orderByDesc('step_order'),
            ]);

            $targetStep = $application->service->workflowSteps->firstOrFail();
            $actor = $this->resolveActor($actorId, $targetStep->role_required);

            $application->update([
                'status' => $nextStatus,
                'completed_at' => now(),
            ]);

            ApplicationLog::create([
                'application_id' => $application->id,
                'workflow_step_id' => $targetStep->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'notes' => $notes ?: ($action === ApplicationAction::APPROVE ? 'Permohonan Disetujui' : 'Permohonan Ditolak'),
            ]);

            $application = $application->refresh();

            User::query()
                ->where('nik', $application->nik)
                ->get()
                ->each(static fn (User $applicant) => $applicant->notify(
                    new ApplicationStatusUpdated($application),
                ));

            return $application;
        });
    }

    /**
     * Ambil posisi aktor yang dipilih petugas atau cocokan default berdasarkan eselon langkah.
     */
    private function resolveActor(?string $actorId, string $roleRequired): Position
    {
        if ($actorId !== null && $actorId !== '') {
            return Position::query()->findOrFail($actorId);
        }

        if (str_starts_with($roleRequired, 'Eselon ')) {
            $echelon = substr($roleRequired, 7);
            $matched = Position::query()
                ->where('echelon', $echelon)
                ->orderBy('title')
                ->first();

            if ($matched !== null) {
                return $matched;
            }
        }

        return Position::query()->orderBy('echelon')->orderBy('title')->firstOrFail();
    }
}
