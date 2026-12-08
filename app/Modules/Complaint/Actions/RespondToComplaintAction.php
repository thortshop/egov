<?php

namespace App\Modules\Complaint\Actions;

use App\Models\User;
use App\Modules\Complaint\Models\Complaint;
use App\Modules\System\Models\SystemAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RespondToComplaintAction
{
    public function execute(
        Complaint $complaint,
        User $user,
        string $status,
        string $responseNotes,
    ): Complaint {
        return DB::transaction(function () use ($complaint, $user, $status, $responseNotes): Complaint {
            $complaint = Complaint::query()->lockForUpdate()->findOrFail($complaint->id);
            $previousStatus = $complaint->status;
            $previousResponseNotes = $complaint->response_notes;

            if (! in_array($status, config("complaints.transitions.{$previousStatus}", []), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status pengaduan ini tidak dapat diubah ke status yang dipilih.',
                ]);
            }

            $complaint->update([
                'status' => $status,
                'response_notes' => $responseNotes,
                'resolved_at' => $status === config('complaints.statuses.resolved') ? now() : null,
            ]);

            SystemAuditLog::query()->create([
                'user_id' => $user->id,
                'action' => 'complaint.responded',
                'description' => "Petugas menindaklanjuti pengaduan {$complaint->id}",
                'old_values' => [
                    'status' => $previousStatus,
                    'response_notes' => $previousResponseNotes,
                ],
                'new_values' => [
                    'status' => $complaint->status,
                    'response_notes' => $complaint->response_notes,
                    'resolved_at' => $complaint->resolved_at?->toIso8601String(),
                ],
            ]);

            return $complaint;
        });
    }
}
