<?php

declare(strict_types=1);

namespace App\Enums;
enum MeasurementQuality: string {
    case RETRY_REQUIRED = 'RETRY_REQUIRED';
    case VALID = 'VALID';
    case UNAVAILABLE = 'UNAVAILABLE';
}
