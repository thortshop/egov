<?php

namespace App\Modules\Marriage\Actions;

use App\Models\User;
use App\Modules\Marriage\Models\MarriageApplication;
use App\Modules\Population\Models\Citizen;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;

class SubmitMarriageApplicationAction
{
    /**
     * @param  array{groom_name: string, bride_name: string, dowry_amount: numeric-string|int|float}  $attributes
     */
    public function execute(Citizen $citizen, User $user, array $attributes): MarriageApplication
    {
        return DB::transaction(function () use ($citizen, $user, $attributes): MarriageApplication {
            $application = MarriageApplication::query()->create([
                ...$attributes,
                'citizen_id' => $citizen->id,
                'status' => config('marriages.initial_status'),
                'legal_basis' => config('marriages.legal_basis'),
                'source_document' => config('marriages.source_document'),
                'is_assumption' => config('marriages.is_assumption'),
                'assumption_note' => config('marriages.assumption_note'),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'marriage.created',
                'description' => "Warga membuat pendaftaran pernikahan {$application->id}",
                'new_values' => [
                    'marriage_application_id' => $application->id,
                    'citizen_id' => $application->citizen_id,
                    'groom_name' => $application->groom_name,
                    'bride_name' => $application->bride_name,
                    'dowry_amount' => $application->dowry_amount,
                    'status' => $application->status,
                    'legal_basis' => $application->legal_basis,
                    'is_assumption' => $application->is_assumption,
                    'assumption_note' => $application->assumption_note,
                ],
            ]);

            return $application;
        });
    }
}
