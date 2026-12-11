<?php

declare(strict_types=1);

namespace App\Enums;
enum Connectivity: string {
    case UNKNOWN = 'UNKNOWN';
    case ONLINE = 'ONLINE';
    case OFFLINE = 'OFFLINE';
}
