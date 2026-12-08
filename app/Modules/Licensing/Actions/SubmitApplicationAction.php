<?php

namespace App\Modules\Licensing\Actions;

use App\Models\User;
use App\Modules\Licensing\Enums\ApplicationAction;
use App\Modules\Licensing\Enums\ApplicationStatus;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationDocument;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Licensing\Models\Service;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use App\Notifications\NewApplicationSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Menangani pengajuan permohonan izin baru dari warga beserta pencatatan log audit awal.
 */
class SubmitApplicationAction
{
    /**
     * Simpan permohonan baru dengan status submitted, buat log awal, dan simpan berkas opsional.
     *
     * @param  array<string, UploadedFile>  $documents
     */
    public function execute(
        string $serviceId,
        string $nik,
        string $applicantName,
        array $documents = [],
    ): Application {
        return DB::transaction(function () use ($serviceId, $nik, $applicantName, $documents): Application {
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

            foreach ($documents as $requirementId => $file) {
                $path = Storage::disk('public')->putFile(
                    "application-documents/{$application->id}",
                    $file,
                );

                if ($path === false) {
                    throw new RuntimeException('Berkas persyaratan gagal disimpan.');
                }

                ApplicationDocument::create([
                    'application_id' => $application->id,
                    'service_requirement_id' => $requirementId,
                    'file_path' => $path,
                ]);
            }

            User::query()
                ->whereHas('position', static fn ($query) => $query->where(
                    'organization_id',
                    $initialStep->organization_id,
                ))
                ->get()
                ->each(static fn (User $officer) => $officer->notify(
                    new NewApplicationSubmitted($application),
                ));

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
