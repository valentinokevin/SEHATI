<?php

declare(strict_types=1);

namespace App\Enums;

enum DeviceType: string
{
    case BLOOD_PRESSURE = 'BLOOD_PRESSURE';
    case PULSE_OXIMETER = 'PULSE_OXIMETER';
    case THERMOMETER = 'THERMOMETER';
    case SCALE = 'SCALE';
    case HEIGHT = 'HEIGHT';
    case GATEWAY = 'GATEWAY';
}
