<?php

namespace App\Modules\Licensing\Enums;

/**
 * Aksi verifikasi/keputusan pada setiap langkah alur perizinan.
 */
enum ApplicationAction: string
{
    case APPROVE = 'approve';
    case REJECT = 'reject';
    case REVISION = 'revision';
    case DOCUMENT_VERIFIED = 'document_verified';
}
