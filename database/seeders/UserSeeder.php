<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Organization\Enums\EchelonLevel;
use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\Position;
use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $dpmptsp = Organization::query()
            ->where('name', 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu')
            ->firstOrFail();
        $pupr = Organization::query()
            ->where('name', 'Dinas Pekerjaan Umum dan Tata Ruang')
            ->firstOrFail();
        $headOfDpmptsp = $this->headOfDepartmentPosition($dpmptsp);
        $headOfPupr = $this->headOfDepartmentPosition($pupr);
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
                'position_id' => $headOfDpmptsp->id,
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'pupr@egov.test'],
            [
                'name' => 'Petugas PUPR EGOV',
                'position_id' => $headOfPupr->id,
                'password' => 'password',
            ],
        );
    }

    private function headOfDepartmentPosition(Organization $organization): Position
    {
        return Position::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'title' => 'Kepala Dinas',
                'echelon' => EchelonLevel::II_B,
            ],
            [
                'legal_basis' => 'Perda No. 6 Tahun 2024 Pasal 11',
                'source_document' => 'Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024',
                'is_assumption' => false,
            ],
        );
    }
}
