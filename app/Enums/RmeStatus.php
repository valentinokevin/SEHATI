<?php

declare(strict_types=1);

namespace App\Enums;
enum RmeStatus: string {
    case NOT_SENT = 'NOT_SENT';
    case PENDING = 'PENDING';
    case ACCEPTED = 'ACCEPTED';
    case FAILED = 'FAILED';
}
