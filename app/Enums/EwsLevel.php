<?php

declare(strict_types=1);

namespace App\Enums;
enum EwsLevel: string {
    case GREEN = 'GREEN';
    case YELLOW = 'YELLOW';
    case RED = 'RED';
}
