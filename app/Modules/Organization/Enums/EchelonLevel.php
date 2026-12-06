<?php

namespace App\Modules\Organization\Enums;

/**
 * Tingkatan eselon jabatan struktural sesuai Perda Kabupaten Kuningan No. 6 Tahun 2024 Pasal 11.
 */
enum EchelonLevel: string
{
    case II_A = 'II.a';
    case II_B = 'II.b';
    case III_A = 'III.a';
    case III_B = 'III.b';
    case IV_A = 'IV.a';
    case IV_B = 'IV.b';
}
