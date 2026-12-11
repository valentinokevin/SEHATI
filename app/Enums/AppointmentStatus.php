<?php

declare(strict_types=1);

namespace App\Enums;
enum AppointmentStatus: string {
    case BOOKED = 'BOOKED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
    case NO_SHOW = 'NO_SHOW';
}
