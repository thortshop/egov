<?php

namespace App\Modules\Licensing\Actions;

use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menangani pengajuan permohonan izin baru dari warga beserta pencatatan log audit awal.
 */
class SubmitApplicationAction
{
    /**
     * Simpan permohonan baru dengan status submitted dan buat ApplicationLog pertama.
     */
    public function execute(string $serviceId, string $nik, string $applicantName): Application
    {
        return DB::transaction(function () use ($serviceId, $nik, $applicantName): Application {
            if (! Citizen::query()->where('nik', $nik)->exists()) {
                throw ValidationException::withMessages([
                    'nik' => 'NIK tidak terdaftar di Disdukcapil',
                ]);
            }

            $service = Service::query()
                ->with(['workflowSteps' => static fn ($query) => $query->orderBy('step_order')])
                ->findOrFail($serviceId);

            $application = Application::create([
                'service_id' => $service->id,
                'nik' => $nik,
                'applicant_name' => $applicantName,
                'status' => ApplicationStatus::SUBMITTED,
                'submitted_at' => now(),
                'completed_at' => null,
            ]);

            $initialStep = $service->workflowSteps->firstOrFail();
            $actor = $this->resolveInitialActor();

            ApplicationLog::create([
                'application_id' => $application->id,
                'workflow_step_id' => $initialStep->id,
                'actor_id' => $actor->id,
                'action' => ApplicationAction::APPROVE,
                'notes' => 'Permohonan Diterima',
            ]);

            return $application;
        });
    }

    /**
     * Tentukan jabatan pelaksana awal penerimaan berkas dari data posisi ter-seed.
     */
    private function resolveInitialActor(): Position
    {
        return Position::query()
            ->orderByDesc('echelon')
            ->orderBy('title')
            ->firstOrFail();
    }
}
