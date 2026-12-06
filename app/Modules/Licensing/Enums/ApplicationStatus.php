<?php

namespace App\Modules\Licensing\Enums;

/**
 * Status siklus hidup permohonan layanan perizinan warga.
 */
enum ApplicationStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case PROCESSING = 'processing';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
}
