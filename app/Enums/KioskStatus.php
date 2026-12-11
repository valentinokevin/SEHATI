<?php

declare(strict_types=1);

namespace App\Enums;
enum KioskStatus: string {
    case INACTIVE = 'INACTIVE';
    case ACTIVE = 'ACTIVE';
    case MAINTENANCE = 'MAINTENANCE';
}
