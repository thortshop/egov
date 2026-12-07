<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Organization\Models\Position;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $headOfDepartment = Position::query()
            ->where('title', 'Kepala Dinas')
            ->firstOrFail();

        User::query()->updateOrCreate(
            ['email' => 'warga@egov.test'],
            [
                'name' => 'Warga EGOV',
                'position_id' => null,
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
