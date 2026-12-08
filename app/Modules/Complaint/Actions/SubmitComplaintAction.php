<?php

namespace App\Modules\Complaint\Actions;

use App\Models\User;
use App\Modules\Complaint\Models\Complaint;
use App\Modules\Population\Models\Citizen;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;

class SubmitComplaintAction
{
    /**
     * @param  array{organization_id: string, title: string, description: string, category: string}  $attributes
     */
    public function execute(Citizen $citizen, User $user, array $attributes): Complaint
    {
        return DB::transaction(function () use ($citizen, $user, $attributes): Complaint {
            $complaint = Complaint::query()->create([
                ...$attributes,
                'citizen_id' => $citizen->id,
                'status' => config('complaints.initial_status'),
                'legal_basis' => config('complaints.legal_basis'),
                'source_document' => config('complaints.source_document'),
                'is_assumption' => config('complaints.is_assumption'),
                'assumption_note' => config('complaints.assumption_note'),
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'complaint.created',
                'description' => "Warga membuat pengaduan {$complaint->id}",
                'new_values' => [
                    'complaint_id' => $complaint->id,
                    'citizen_id' => $complaint->citizen_id,
                    'organization_id' => $complaint->organization_id,
                    'title' => $complaint->title,
                    'description' => $complaint->description,
                    'category' => $complaint->category,
                    'status' => $complaint->status,
                    'legal_basis' => $complaint->legal_basis,
                    'is_assumption' => $complaint->is_assumption,
                    'assumption_note' => $complaint->assumption_note,
                ],
            ]);

            return $complaint;
        });
    }
}
