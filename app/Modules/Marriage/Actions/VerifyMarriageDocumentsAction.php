<?php

namespace App\Modules\Marriage\Actions;

use App\Models\User;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyMarriageDocumentsAction
{
    public function execute(MarriageApplication $application, User $user): MarriageApplication
    {
        return DB::transaction(function () use ($application, $user): MarriageApplication {
            $application = MarriageApplication::query()->lockForUpdate()->findOrFail($application->id);
            $previousStatus = $application->status;
            $nextStatus = config('marriages.statuses.registered_kua');

            if (! in_array($nextStatus, config("marriages.transitions.{$previousStatus}", []), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Berkas N1-N4 hanya dapat diverifikasi saat pengajuan menunggu verifikasi.',
                ]);
            }

            $verifiedAt = now();
            $application->update([
                'status' => $nextStatus,
                'documents_verified_at' => $verifiedAt,
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'marriage.documents_verified',
                'description' => "Petugas memverifikasi berkas N1-N4 untuk pendaftaran {$application->id}",
                'old_values' => [
                    'status' => $previousStatus,
                    'documents_verified_at' => null,
                ],
                'new_values' => [
                    'status' => $application->status,
                    'documents_verified_at' => $application->documents_verified_at?->toIso8601String(),
                ],
            ]);

            return $application;
        });
    }
}
