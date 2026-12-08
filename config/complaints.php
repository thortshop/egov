<?php

return [
    'statuses' => [
        'open' => 'open',
        'in_progress' => 'in_progress',
        'resolved' => 'resolved',
        'rejected' => 'rejected',
    ],
    'initial_status' => 'open',
    'response_statuses' => ['in_progress', 'resolved'],
    'transitions' => [
        'open' => ['in_progress', 'resolved'],
        'in_progress' => ['in_progress', 'resolved'],
        'resolved' => [],
        'rejected' => [],
    ],
    'legal_basis' => 'Perpres No. 76 Tahun 2013 tentang Pengelolaan Pengaduan Pelayanan Publik',
    'source_document' => 'Peraturan Presiden Nomor 76 Tahun 2013 tentang Pengelolaan Pengaduan Pelayanan Publik',
    'is_assumption' => true,
    'assumption_note' => 'Kategori, OPD tujuan, status, dan alur tindak lanjut merupakan konfigurasi simulasi, bukan klaim atas prosedur operasional resmi.',
];
