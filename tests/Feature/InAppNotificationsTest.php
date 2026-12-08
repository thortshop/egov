<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Licensing\Models\Application;
use App\Modules\Licensing\Models\Service;
use App\Notifications\ApplicationStatusUpdated;
use App\Notifications\NewApplicationSubmitted;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InAppNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_application_notifies_only_officers_in_the_assigned_opd(): void
    {
        [$warga, $petugas, $pupr, $service] = $this->seedNotificationScenario();

        $this->actingAs($warga)
            ->post('/applications', [
                'service_id' => $service->id,
                'nik' => $warga->nik,
                'applicant_name' => 'Warga Notifikasi (Fiktif)',
            ])
            ->assertRedirect('/applications/create');

        $this->assertSame(
            1,
            $petugas->notifications()->where('type', NewApplicationSubmitted::class)->count(),
        );
        $this->assertSame(
            0,
            $pupr->notifications()->where('type', NewApplicationSubmitted::class)->count(),
        );
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_application_status_update_notifies_the_applicant_and_can_be_marked_as_read(): void
    {
        [$warga, $petugas, , $service] = $this->seedNotificationScenario();

        $this->actingAs($warga)
            ->post('/applications', [
                'service_id' => $service->id,
                'nik' => $warga->nik,
                'applicant_name' => 'Warga Status (Fiktif)',
            ])
            ->assertRedirect('/applications/create');

        $application = Application::query()
            ->where('applicant_name', 'Warga Status (Fiktif)')
            ->firstOrFail();

        $this->actingAs($petugas)
            ->post("/admin/applications/{$application->id}/action", [
                'action' => 'approve',
                'actor_id' => $petugas->position_id,
            ])
            ->assertRedirect('/admin/applications');

        $notification = $warga->notifications()
            ->where('type', ApplicationStatusUpdated::class)
            ->firstOrFail();

        $this->assertSame('approved', $notification->data['status']);
        $this->assertSame(
            0,
            $petugas->notifications()->where('type', ApplicationStatusUpdated::class)->count(),
        );

        $this->actingAs($warga)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.unread_count', 1)
                ->where('notifications.latest.0.id', $notification->id)
                ->where('notifications.latest.0.data.status', 'approved')
            );

        $this->post("/notifications/{$notification->id}/mark-as-read")
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);

        $officerNotification = $petugas->notifications()
            ->where('type', NewApplicationSubmitted::class)
            ->firstOrFail();

        $this->post("/notifications/{$officerNotification->id}/mark-as-read")
            ->assertNotFound();
    }

    public function test_rejected_application_notifies_the_applicant_with_the_rejected_status(): void
    {
        [$warga, $petugas, , $service] = $this->seedNotificationScenario();

        $this->actingAs($warga)
            ->post('/applications', [
                'service_id' => $service->id,
                'nik' => $warga->nik,
                'applicant_name' => 'Warga Ditolak (Fiktif)',
            ]);

        $application = Application::query()
            ->where('applicant_name', 'Warga Ditolak (Fiktif)')
            ->firstOrFail();

        $this->actingAs($petugas)
            ->post("/admin/applications/{$application->id}/action", [
                'action' => 'reject',
                'actor_id' => $petugas->position_id,
            ])
            ->assertRedirect('/admin/applications');

        $notification = $warga->notifications()
            ->where('type', ApplicationStatusUpdated::class)
            ->firstOrFail();

        $this->assertSame('rejected', $notification->data['status']);
    }

    /**
     * @return array{User, User, User, Service}
     */
    private function seedNotificationScenario(): array
    {
        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
            UserSeeder::class,
        ]);

        return [
            User::query()->where('email', 'warga@egov.test')->firstOrFail(),
            User::query()->where('email', 'petugas@egov.test')->firstOrFail(),
            User::query()->where('email', 'pupr@egov.test')->firstOrFail(),
            Service::query()->where('name', 'Izin Usaha Mikro')->firstOrFail(),
        ];
    }
}
