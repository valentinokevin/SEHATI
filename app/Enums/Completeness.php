<?php

declare(strict_types=1);

namespace App\Enums;
enum Completeness: string {
    case INCOMPLETE = 'INCOMPLETE';
    case COMPLETE = 'COMPLETE';
}
