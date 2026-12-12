<?php

declare(strict_types=1);

namespace App\Enums;

enum KioskSessionCloseReason: string
{
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
    case HANDOVER = 'HANDOVER';
}
