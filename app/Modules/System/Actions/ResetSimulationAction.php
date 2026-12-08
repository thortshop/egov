<?php

namespace App\Modules\System\Actions;

use App\Modules\Licensing\Services\SimulatorClock;
use Database\Seeders\LicensingSeeder;
use Illuminate\Support\Facades\DB;

class ResetSimulationAction
{
    public function execute(SimulatorClock $clock, LicensingSeeder $licensingSeeder): void
    {
        DB::transaction(function () use ($licensingSeeder): void {
            DB::table('application_documents')->delete();
            DB::table('application_logs')->delete();
            DB::table('applications')->delete();
            DB::table('notifications')->delete();
            // A full simulation reset is the explicit exception that clears its append-only history.
            DB::table('system_audit_logs')->delete();

            DB::table('service_requirements')->delete();
            DB::table('workflow_steps')->delete();
            DB::table('services')->delete();

            $licensingSeeder->run();
        });

        $clock->reset();
    }
}
