<?php

declare(strict_types=1);

namespace App\Enums;
enum MeasurementSource: string {
    case IOT = 'IOT';
    case MANUAL = 'MANUAL';
    case SIMULATED = 'SIMULATED';
    case EXTERNAL = 'EXTERNAL';
}
