<?php

declare(strict_types=1);

namespace App\Enums;

enum KioskSessionKind: string
{
    case SCREENING = 'SCREENING';
    case CONSULTATION = 'CONSULTATION';
}
