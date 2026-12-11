<?php

declare(strict_types=1);

namespace App\Enums;
enum ReviewStatus: string {
    case PENDING = 'PENDING';
    case IN_REVIEW = 'IN_REVIEW';
    case COMPLETED = 'COMPLETED';
}
