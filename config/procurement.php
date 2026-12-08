<?php

return [
    'legal_basis' => 'Perpres No. 46 Tahun 2025 Pasal 42',
    'source_document' => 'Perpres Nomor 46 Tahun 2025 tentang Perubahan Kedua Perpres Nomor 16 Tahun 2018; Peraturan LKPP Nomor 2 Tahun 2026 tentang Katalog Elektronik dalam Pengadaan Barang/Jasa Pemerintah (rujukan katalog, bukan dasar transisi tender)',
    'status_transitions' => [
        'draft' => ['open'],
        'open' => ['evaluating'],
        'evaluating' => ['completed'],
        'completed' => [],
    ],
    'status_action_labels' => [
        'draft' => 'Buka Tender',
        'open' => 'Mulai Evaluasi',
        'evaluating' => 'Selesaikan Paket',
    ],
    'status_assumption_note' => 'Urutan status paket adalah penyederhanaan untuk simulasi dan bukan representasi lengkap tahapan regulasi.',
    'price_rule_assumption_note' => 'Perbandingan penawaran dengan HPS mengikuti permintaan simulasi dan perlu diverifikasi terhadap ketentuan evaluasi yang berlaku.',
    'package_assumption_note' => 'Validasi HPS terhadap pagu dan nilai awal paket mengikuti permintaan simulasi; penerapan pasal hukum perlu diverifikasi.',
    'vendor_assumption_note' => 'Nama, akun, dan NPWP vendor adalah data sintetis untuk simulasi, bukan identitas badan usaha nyata.',
    'specification_change_assumption_note' => 'Flag perubahan spesifikasi setelah tender dibuka adalah indikator anomali simulasi, bukan kesimpulan terjadinya fraud.',
];
