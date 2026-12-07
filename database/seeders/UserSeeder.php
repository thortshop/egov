<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $headOfDepartment = Position::query()
            ->where('title', 'Kepala Dinas')
            ->firstOrFail();
        $wargaNik = Citizen::query()
            ->orderBy('nik')
            ->firstOrFail()
            ->nik;

        User::query()->updateOrCreate(
            ['email' => 'warga@egov.test'],
            [
                'name' => 'Warga EGOV',
                'position_id' => null,
                'nik' => $wargaNik,
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'petugas@egov.test'],
            [
                'name' => 'Petugas EGOV',
                'position_id' => $headOfDepartment->id,
                'password' => 'password',
            ],
        );
    }
}
