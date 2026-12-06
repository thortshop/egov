<?php

namespace Database\Seeders;

use App\Modules\Organization\Enums\EchelonLevel;
use App\Modules\Organization\Models\Position;
use Illuminate\Database\Seeder;

/**
 * Mengisi katalog jabatan struktural berdasarkan Perda Kabupaten Kuningan
 * Nomor 6 Tahun 2024 Pasal 11.
 */
class PositionSeeder extends Seeder
{
    private const LEGAL_BASIS = 'Perda No. 6 Tahun 2024 Pasal 11';

    private const SOURCE_DOCUMENT = 'Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->echelonMap() as [$echelon, $titles]) {
            foreach ($titles as $title) {
                Position::query()->updateOrCreate(
                    [
                        'organization_id' => null,
                        'title' => $title,
                        'echelon' => $echelon,
                    ],
                    [
                        'legal_basis' => self::LEGAL_BASIS,
                        'source_document' => self::SOURCE_DOCUMENT,
                        'is_assumption' => false,
                    ]
                );
            }
        }
    }

    /**
     * Peta tingkatan eselon dan daftar jabatan struktural sesuai Pasal 11.
     *
     * @return list<array{0: EchelonLevel, 1: list<string>}>
     */
    private function echelonMap(): array
    {
        return [
            [
                EchelonLevel::II_A,
                [
                    'Sekretaris Daerah',
                ],
            ],
            [
                EchelonLevel::II_B,
                [
                    'Sekretaris DPRD',
                    'Inspektur Daerah',
                    'Asisten Sekretaris Daerah',
                    'Kepala Dinas',
                    'Kepala Badan',
                    'Staf Ahli Bupati',
                    'Direktur RSUD Kelas A/B',
                    'Direktur RS Khusus Daerah Kelas A',
                ],
            ],
            [
                EchelonLevel::III_A,
                [
                    'Kepala Bagian (Setda/Setwan)',
                    'Sekretaris Inspektorat',
                    'Inspektur Pembantu',
                    'Sekretaris Dinas',
                    'Sekretaris Badan',
                    'Camat',
                    'Direktur RSUD Kelas C',
                    'Wakil Direktur RSUD Kelas B',
                ],
            ],
            [
                EchelonLevel::III_B,
                [
                    'Kepala Bidang (Dinas/Badan)',
                    'Sekretaris Kecamatan',
                    'Direktur RSUD Kelas D',
                    'Kepala Bagian/Bidang pada RSUD Kelas B',
                    'Kepala Bagian/Bidang pada RS Daerah',
                ],
            ],
            [
                EchelonLevel::IV_A,
                [
                    'Kasubbag (Setda/Setwan/Inspektorat/Dinas/Badan)',
                    'Kasi (Dinas/Badan/Kecamatan)',
                    'Kepala UPT Dinas Tipe A',
                    'Kepala UPT Badan',
                    'Lurah',
                    'Kasubbag/Kasi RSUD Kelas C',
                ],
            ],
            [
                EchelonLevel::IV_B,
                [
                    'Kepala UPT Dinas Tipe B',
                    'Kasubbag UPT Dinas Tipe A/Badan',
                    'Kasubbag Kecamatan',
                    'Sekretaris Kelurahan',
                    'Kasi Kelurahan',
                ],
            ],
        ];
    }
}
