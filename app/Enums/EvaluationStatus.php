<?php

declare(strict_types=1);

namespace App\Enums;
enum EvaluationStatus: string {
    case NOT_EVALUATED = 'NOT_EVALUATED';
    case PARTIAL = 'PARTIAL';
    case EVALUATED = 'EVALUATED';
}
