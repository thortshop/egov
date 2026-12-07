<?php

namespace App\Modules\Licensing\Queries;

use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\ApplicationLog;
use App\Modules\Organization\Models\Position;

/**
 * Mengambil daftar permohonan masuk beserta riwayat audit trail dan opsi jabatan petugas.
 */
class ListApplicationsQuery
{
    /**
     * Ambil daftar permohonan untuk tampilan Mode Petugas.
     *
     * @return list<array{
     *     id: string,
     *     applicant_name: string,
     *     status: string,
     *     service_name: string,
     *     organization_name: string,
     *     submitted_at: ?string,
     *     completed_at: ?string,
     *     logs: list<array{
     *         id: string,
     *         step_name: string,
     *         actor_title: string,
     *         actor_echelon: string,
     *         action: string,
     *         notes: ?string,
     *         created_at: ?string
     *     }>
     * }>
     */
    public function applications(): array
    {
        return Application::query()
            ->with([
                'service.organization',
                'logs' => static fn ($query) => $query->orderBy('created_at'),
                'logs.workflowStep',
                'logs.actor',
            ])
            ->latest('created_at')
            ->get()
            ->map(static fn (Application $application): array => [
                'id' => $application->id,
                'applicant_name' => $application->applicant_name,
                'status' => $application->status->value,
                'service_name' => $application->service->name,
                'organization_name' => $application->service->organization->name,
                'submitted_at' => $application->submitted_at?->format('Y-m-d H:i'),
                'completed_at' => $application->completed_at?->format('Y-m-d H:i'),
                'logs' => $application->logs
                    ->map(static fn (ApplicationLog $log): array => [
                        'id' => $log->id,
                        'step_name' => $log->workflowStep->name,
                        'actor_title' => $log->actor->title,
                        'actor_echelon' => $log->actor->echelon->value,
                        'action' => $log->action->value,
                        'notes' => $log->notes,
                        'created_at' => $log->created_at?->format('Y-m-d H:i'),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Ambil daftar jabatan struktural sebagai pilihan aktor petugas.
     *
     * @return list<array{id: string, title: string, echelon: string}>
     */
    public function positions(): array
    {
        return Position::query()
            ->orderBy('echelon')
            ->orderBy('title')
            ->get()
            ->map(static fn (Position $position): array => [
                'id' => $position->id,
                'title' => $position->title,
                'echelon' => $position->echelon->value,
            ])
            ->values()
            ->all();
    }
}
