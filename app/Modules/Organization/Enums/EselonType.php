<?php

namespace App\Modules\Organization\Enums;

/**
 * Tipologi besaran beban kerja OPD berdasarkan Perda Kabupaten Kuningan No. 6 Tahun 2024.
 */
enum EselonType: string
{
    case TIPE_A = 'Tipe A';
    case TIPE_B = 'Tipe B';
    case TIPE_C = 'Tipe C';
}
