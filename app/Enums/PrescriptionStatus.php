<?php

declare(strict_types=1);

namespace App\Enums;
enum PrescriptionStatus: string {
    case DRAFT = 'DRAFT';
    case ISSUED = 'ISSUED';
    case CANCELLED = 'CANCELLED';
}
