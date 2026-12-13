<?php

declare(strict_types=1);

namespace App\Enums;

enum ConsentPurpose: string
{
    case IDENTITY = 'IDENTITY';
    case SCREENING = 'SCREENING';
    case GUARDIAN = 'GUARDIAN';
}
