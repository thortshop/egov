<?php

namespace App\Notifications;

use App\Modules\Licensing\Models\Application;
use Illuminate\Notifications\Notification;

class ApplicationStatusUpdated extends Notification
{
    public function __construct(
        private readonly Application $application,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, int|string>
     */
    public function toDatabase(object $notifiable): array
    {
        $status = $this->application->status->value;
        $statusLabel = $status === 'approved' ? 'disetujui' : 'ditolak';
        $serviceName = $this->application->service->name;

        return [
            'application_id' => $this->application->id,
            'service_name' => $serviceName,
            'status' => $status,
            'message' => "Permohonan {$serviceName} Anda {$statusLabel}.",
        ];
    }
}
