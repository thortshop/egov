<?php

namespace Database\Seeders;

use App\Modules\Population\Models\Citizen;
use Illuminate\Database\Seeder;

/**
 * Mengisi data sintetis warga untuk simulasi Disdukcapil.
 */
class CitizenSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->citizens() as $citizen) {
            Citizen::query()->updateOrCreate(
                ['nik' => $citizen['nik']],
                [
                    'name' => $citizen['name'],
                    'address' => $citizen['address'],
                    'is_assumption' => true,
                ]
            );
        }
    }

    /**
     * @return list<array{nik: string, name: string, address: string}>
     */
    private function citizens(): array
    {
        return [
            [
                'nik' => '3201010000000001',
                'name' => 'Budi Santoso (Fiktif)',
                'address' => 'Jalan Simulasi 1, Kabupaten Kuningan (Fiktif)',
            ],
            [
                'nik' => '3201010000000002',
                'name' => 'Siti Aminah (Fiktif)',
                'address' => 'Jalan Simulasi 2, Kabupaten Kuningan (Fiktif)',
            ],
            [
                'nik' => '3201010000000003',
                'name' => 'Andi Wijaya (Fiktif)',
                'address' => 'Jalan Simulasi 3, Kabupaten Kuningan (Fiktif)',
            ],
        ];
    }
}
