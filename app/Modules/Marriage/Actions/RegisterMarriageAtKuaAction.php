<?php

namespace App\Modules\Marriage\Actions;

use App\Models\User;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterMarriageAtKuaAction
{
    public function execute(
        MarriageApplication $application,
        User $user,
        string $weddingDate,
    ): MarriageApplication {
        return DB::transaction(function () use ($application, $user, $weddingDate): MarriageApplication {
            $application = MarriageApplication::query()->lockForUpdate()->findOrFail($application->id);
            $previousStatus = $application->status;
            $previousWeddingDate = $application->wedding_date?->toDateString();
            $nextStatus = config('marriages.statuses.completed');

            if (! in_array($nextStatus, config("marriages.transitions.{$previousStatus}", []), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pendaftaran KUA hanya dapat diselesaikan setelah berkas N1-N4 diverifikasi.',
                ]);
            }

            $application->update([
                'status' => $nextStatus,
                'wedding_date' => $weddingDate,
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'marriage.kua_registered',
                'description' => "Petugas menyelesaikan pendaftaran KUA {$application->id}",
                'old_values' => [
                    'status' => $previousStatus,
                    'wedding_date' => $previousWeddingDate,
                ],
                'new_values' => [
                    'status' => $application->status,
                    'wedding_date' => $application->wedding_date?->toDateString(),
                ],
            ]);

            return $application;
        });
    }
}
