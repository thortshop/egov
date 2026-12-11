<?php

return [
    'statuses' => [
        'draft' => 'draft',
        'waiting_for_n1_n4' => 'waiting_for_n1_n4',
        'registered_kua' => 'registered_kua',
        'completed' => 'completed',
    ],
    'status_labels' => [
        'draft' => 'Draf',
        'waiting_for_n1_n4' => 'Menunggu Verifikasi N1-N4',
        'registered_kua' => 'Terdaftar di KUA',
        'completed' => 'Pendaftaran Selesai',
    ],
    'initial_status' => 'waiting_for_n1_n4',
    'transitions' => [
        'draft' => ['waiting_for_n1_n4'],
        'waiting_for_n1_n4' => ['registered_kua'],
        'registered_kua' => ['completed'],
        'completed' => [],
    ],
    'legal_basis' => 'UU No. 1 Tahun 1974 tentang Perkawinan & PMA No. 20 Tahun 2019',
    'source_document' => 'UU No. 1 Tahun 1974 tentang Perkawinan; PMA No. 20 Tahun 2019',
    'is_assumption' => true,
    'assumption_note' => 'Alur koordinasi Pemda-KUA, verifikasi N1-N4, transisi status, dan data contoh merupakan asumsi simulasi untuk pembelajaran, bukan representasi layanan resmi.',
];
