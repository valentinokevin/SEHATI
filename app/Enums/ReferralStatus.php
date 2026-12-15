<?php

declare(strict_types=1);

namespace App\Enums;

enum ReferralStatus: string
{
    case RECORDED = 'RECORDED';
    case RESOLVED = 'RESOLVED';
    case CANCELLED = 'CANCELLED';
}
