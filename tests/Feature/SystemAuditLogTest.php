<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Licensing\Models\Service;
use App\Modules\Licensing\Models\WorkflowStep;
use App\Modules\System\Models\SystemAuditLog;
use Database\Seeders\CitizenSeeder;
use Database\Seeders\LicensingSeeder;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\PositionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

class SystemAuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $petugasUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            OrganizationSeeder::class,
            PositionSeeder::class,
            CitizenSeeder::class,
            LicensingSeeder::class,
        ]);

        $this->petugasUser = $this->createPetugasUser();
        $this->actingAs($this->petugasUser);
    }

    public function test_sla_changes_are_audited_with_actor_description_and_old_and_new_values(): void
    {
        $step = Service::query()
            ->where('name', 'Izin Mendirikan Bangunan (PBG)')
            ->firstOrFail()
            ->workflowSteps()
            ->where('name', 'Verifikasi Teknis Tata Ruang')
            ->firstOrFail();

        $this->actingAs($this->petugasUser)
            ->patch("/admin/workflows/{$step->id}/sla", ['sla_hours' => 2])
            ->assertRedirect('/admin/workflows');

        $log = DB::table('system_audit_logs')->firstOrFail();

        $this->assertSame($this->petugasUser->id, $log->user_id);
        $this->assertSame('workflow_step.sla_updated', $log->action);
        $this->assertSame(
            'Mengubah SLA Verifikasi Teknis Tata Ruang dari 72 jam menjadi 2 jam',
            $log->description
        );
        $this->assertSame(['sla_hours' => 72], json_decode($log->old_values, true, flags: JSON_THROW_ON_ERROR));
        $this->assertSame(['sla_hours' => 2], json_decode($log->new_values, true, flags: JSON_THROW_ON_ERROR));
    }

    public function test_created_workflow_steps_are_audited_with_new_values(): void
    {
        $service = Service::query()
            ->where('name', 'Perekaman KTP-el')
            ->firstOrFail();

        $this->actingAs($this->petugasUser)
            ->post("/admin/workflows/{$service->id}/steps", [
                'name' => 'Pemeriksaan Akhir (Simulasi)',
                'role_required' => 'Operator',
                'sla_hours' => 12,
                'organization_id' => $service->organization_id,
                'legal_basis' => 'Asumsi simulasi: pemeriksaan akhir tambahan.',
                'source_document' => null,
                'is_assumption' => true,
            ])
            ->assertRedirect('/admin/workflows');

        $log = DB::table('system_audit_logs')->firstOrFail();

        $this->assertSame($this->petugasUser->id, $log->user_id);
        $this->assertSame('workflow_step.created', $log->action);
        $this->assertSame(
            'Menambahkan langkah Pemeriksaan Akhir (Simulasi) pada layanan Perekaman KTP-el',
            $log->description
        );
        $this->assertNull($log->old_values);
        $this->assertSame([
            'service_id' => $service->id,
            'name' => 'Pemeriksaan Akhir (Simulasi)',
            'role_required' => 'Operator',
            'sla_hours' => 12,
            'organization_id' => $service->organization_id,
            'step_order' => 2,
            'legal_basis' => 'Asumsi simulasi: pemeriksaan akhir tambahan.',
            'source_document' => null,
            'is_assumption' => true,
        ], json_decode($log->new_values, true, flags: JSON_THROW_ON_ERROR));
    }

    public function test_deleted_workflow_steps_are_audited_with_old_values(): void
    {
        $step = Service::query()
            ->where('name', 'Izin Usaha Mikro')
            ->firstOrFail()
            ->workflowSteps()
            ->where('step_order', 3)
            ->firstOrFail();

        $this->actingAs($this->petugasUser)
            ->delete("/admin/workflows/{$step->id}")
            ->assertRedirect('/admin/workflows');

        $log = DB::table('system_audit_logs')->firstOrFail();

        $this->assertSame($this->petugasUser->id, $log->user_id);
        $this->assertSame('workflow_step.deleted', $log->action);
        $this->assertSame(
            'Menghapus langkah Penandatanganan Izin dari layanan Izin Usaha Mikro',
            $log->description
        );
        $this->assertSame([
            'service_id' => $step->service_id,
            'name' => 'Penandatanganan Izin',
            'role_required' => 'Eselon II.b',
            'sla_hours' => 24,
            'organization_id' => $step->organization_id,
            'step_order' => 3,
            'legal_basis' => null,
            'source_document' => null,
            'is_assumption' => true,
        ], json_decode($log->old_values, true, flags: JSON_THROW_ON_ERROR));
        $this->assertNull($log->new_values);
    }

    public function test_audit_log_page_is_available_only_to_petugas_and_shows_actor_and_details(): void
    {
        $step = WorkflowStep::query()->firstOrFail();

        $this->actingAs($this->petugasUser)
            ->patch("/admin/workflows/{$step->id}/sla", ['sla_hours' => 60])
            ->assertRedirect('/admin/workflows');

        $this->actingAs($this->petugasUser)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.user.name', $this->petugasUser->name)
                ->where('logs.data.0.action', 'workflow_step.sla_updated')
                ->where('logs.data.0.description', "Mengubah SLA {$step->name} dari 24 jam menjadi 60 jam")
            );

        $this->actingAs($this->createWargaUser())
            ->get('/admin/audit-logs')
            ->assertForbidden();
    }

    public function test_audit_log_entries_cannot_be_updated(): void
    {
        $step = WorkflowStep::query()->firstOrFail();

        $this->actingAs($this->petugasUser)
            ->patch("/admin/workflows/{$step->id}/sla", ['sla_hours' => 60])
            ->assertRedirect('/admin/workflows');

        $log = SystemAuditLog::query()->firstOrFail();

        $this->expectException(LogicException::class);
        $log->update(['description' => 'Perubahan yang tidak diizinkan']);
    }

    public function test_audit_log_entries_cannot_be_deleted(): void
    {
        $step = WorkflowStep::query()->firstOrFail();

        $this->actingAs($this->petugasUser)
            ->patch("/admin/workflows/{$step->id}/sla", ['sla_hours' => 60])
            ->assertRedirect('/admin/workflows');

        $log = SystemAuditLog::query()->firstOrFail();

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
