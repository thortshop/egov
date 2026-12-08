<?php

namespace App\Notifications;

use App\Modules\Licensing\Models\Application;
use Illuminate\Notifications\Notification;

class NewApplicationSubmitted extends Notification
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
        $serviceName = $this->application->service->name;

        return [
            'application_id' => $this->application->id,
            'service_name' => $serviceName,
            'applicant_name' => $this->application->applicant_name,
            'message' => "Permohonan {$serviceName} baru diajukan oleh {$this->application->applicant_name}.",
        ];
    }
}
