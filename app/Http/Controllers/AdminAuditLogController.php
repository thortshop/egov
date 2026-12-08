<?php

namespace App\Http\Controllers;

use App\Modules\System\Models\SystemAuditLog;
use Inertia\Inertia;
use Inertia\Response;

class AdminAuditLogController extends Controller
{
    public function index(): Response
    {
        $logs = SystemAuditLog::query()
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->through(static fn (SystemAuditLog $log): array => [
                'id' => $log->id,
                'user' => ['name' => $log->user->name],
                'action' => $log->action,
                'description' => $log->description,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
            ]);

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
        ]);
    }
}
