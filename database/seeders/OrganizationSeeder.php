<?php

namespace Database\Seeders;

use App\Modules\Organization\Enums\EselonType;
use App\Modules\Organization\Enums\OrganizationType;
use App\Modules\Organization\Models\Organization;
use Illuminate\Database\Seeder;

/**
 * Mengisi data 60 Organisasi Perangkat Daerah (OPD) Kabupaten Kuningan
 * berdasarkan Perda Kabupaten Kuningan Nomor 6 Tahun 2024 Pasal 4 ayat (1).
 */
class OrganizationSeeder extends Seeder
{
    private const LEGAL_BASIS = 'Perda No. 6 Tahun 2024 Pasal 4 ayat (1)';

    private const SOURCE_DOCUMENT = 'Peraturan Daerah Kabupaten Kuningan Nomor 6 Tahun 2024';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->definitions() as $item) {
            Organization::query()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'type' => $item['type'],
                    'eselon_type' => $item['eselon_type'],
                    'legal_basis' => self::LEGAL_BASIS,
                    'source_document' => self::SOURCE_DOCUMENT,
                    'is_assumption' => false,
                ]
            );
        }
    }

    /**
     * Daftar 60 OPD Kabupaten Kuningan sesuai Perda No. 6 Tahun 2024.
     *
     * @return list<array{name: string, type: OrganizationType, eselon_type: EselonType}>
     */
    private function definitions(): array
    {
        $staffUnits = [
            ['name' => 'Sekretariat Daerah', 'type' => OrganizationType::SEKRETARIAT, 'eselon_type' => EselonType::TIPE_A],
            ['name' => 'Sekretariat DPRD', 'type' => OrganizationType::SEKRETARIAT, 'eselon_type' => EselonType::TIPE_A],
            ['name' => 'Inspektorat Daerah', 'type' => OrganizationType::INSPEKTORAT, 'eselon_type' => EselonType::TIPE_A],
        ];

        $dinasList = [
            ['Dinas Pendidikan dan Kebudayaan', EselonType::TIPE_A],
            ['Dinas Kesehatan', EselonType::TIPE_A],
            ['Dinas Pekerjaan Umum dan Tata Ruang', EselonType::TIPE_B],
            ['Dinas Perumahan, Kawasan Permukiman dan Pertanahan', EselonType::TIPE_A],
            ['Satuan Polisi Pamong Praja', EselonType::TIPE_A],
            ['Dinas Sosial', EselonType::TIPE_A],
            ['Dinas Pengendalian Penduduk, Keluarga Berencana, Pemberdayaan Perempuan dan Perlindungan Anak', EselonType::TIPE_A],
            ['Dinas Tenaga Kerja dan Transmigrasi', EselonType::TIPE_B],
            ['Dinas Ketahanan Pangan dan Pertanian', EselonType::TIPE_A],
            ['Dinas Lingkungan Hidup', EselonType::TIPE_A],
            ['Dinas Kependudukan dan Pencatatan Sipil', EselonType::TIPE_A],
            ['Dinas Pemberdayaan Masyarakat dan Desa', EselonType::TIPE_A],
            ['Dinas Perhubungan', EselonType::TIPE_A],
            ['Dinas Komunikasi dan Informatika', EselonType::TIPE_A],
            ['Dinas Kearsipan dan Perpustakaan', EselonType::TIPE_C],
            ['Dinas Koperasi, Usaha Kecil dan Menengah, Perdagangan dan Perindustrian', EselonType::TIPE_A],
            ['Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu', EselonType::TIPE_A],
            ['Dinas Pemuda, Olahraga dan Pariwisata', EselonType::TIPE_A],
            ['Dinas Perikanan dan Peternakan', EselonType::TIPE_B],
            ['Dinas Pemadam Kebakaran dan Penyelamatan', EselonType::TIPE_C],
        ];

        $badanList = [
            ['Badan Perencanaan Pembangunan, Riset dan Inovasi Daerah', EselonType::TIPE_A],
            ['Badan Pengelolaan Pendapatan Daerah', EselonType::TIPE_B],
            ['Badan Pengelolaan Keuangan dan Aset Daerah', EselonType::TIPE_B],
            ['Badan Kepegawaian dan Pengembangan Sumber Daya Manusia', EselonType::TIPE_A],
            ['Badan Kesatuan Bangsa dan Politik', EselonType::TIPE_A],
        ];

        $kecamatanNames = [
            'Kadugede', 'Ciniru', 'Subang', 'Ciwaru', 'Cibingbin', 'Luragung',
            'Lebakwangi', 'Garawangi', 'Kuningan', 'Ciawigebang', 'Cidahu', 'Jalaksana',
            'Cilimus', 'Mandirancan', 'Selajambe', 'Kramatmulya', 'Darma', 'Cigugur',
            'Pasawahan', 'Nusaherang', 'Cipicung', 'Pancalang', 'Japara', 'Cimahi',
            'Cilebak', 'Hantara', 'Kalimanggis', 'Cibeureum', 'Karangkancana', 'Maleber',
            'Sindangagung', 'Cigandamekar',
        ];

        $dinas = array_map(
            static fn (array $row): array => [
                'name' => $row[0],
                'type' => OrganizationType::DINAS,
                'eselon_type' => $row[1],
            ],
            $dinasList
        );

        $badan = array_map(
            static fn (array $row): array => [
                'name' => $row[0],
                'type' => OrganizationType::BADAN,
                'eselon_type' => $row[1],
            ],
            $badanList
        );

        $kecamatan = array_map(
            static fn (string $name): array => [
                'name' => 'Kecamatan '.$name,
                'type' => OrganizationType::KECAMATAN,
                'eselon_type' => EselonType::TIPE_A,
            ],
            $kecamatanNames
        );

        return array_merge($staffUnits, $dinas, $badan, $kecamatan);
    }
}
