<?php

namespace App\Modules\Procurement\Enums;

enum ProcurementStatus: string
{
    case DRAFT = 'draft';
    case OPEN = 'open';
    case EVALUATING = 'evaluating';
    case COMPLETED = 'completed';
}
