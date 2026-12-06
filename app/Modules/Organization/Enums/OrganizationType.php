<?php

namespace App\Modules\Organization\Enums;

/**
 * Klasifikasi jenis Organisasi Perangkat Daerah (OPD) Kabupaten Kuningan.
 */
enum OrganizationType: string
{
    case DINAS = 'Dinas';
    case BADAN = 'Badan';
    case SEKRETARIAT = 'Sekretariat';
    case INSPEKTORAT = 'Inspektorat';
    case KECAMATAN = 'Kecamatan';
}
