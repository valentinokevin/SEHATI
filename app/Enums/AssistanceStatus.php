<?php

declare(strict_types=1);

namespace App\Enums;
enum AssistanceStatus: string {
    case REQUESTED = 'REQUESTED';
    case ACKNOWLEDGED = 'ACKNOWLEDGED';
    case RESOLVED = 'RESOLVED';
}
