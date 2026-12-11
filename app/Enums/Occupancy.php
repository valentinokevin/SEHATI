<?php

declare(strict_types=1);

namespace App\Enums;
enum Occupancy: string {
    case FREE = 'FREE';
    case SCREENING = 'SCREENING';
    case CONSULTATION = 'CONSULTATION';
}
