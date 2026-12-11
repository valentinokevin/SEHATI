<?php

declare(strict_types=1);

namespace App\Enums;
enum IdentityStatus: string {
    case PENDING = 'PENDING';
    case VERIFIED = 'VERIFIED';
    case FAILED = 'FAILED';
    case EXPIRED = 'EXPIRED';
}
