<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationOutcome: string
{
    case SUCCESS = 'SUCCESS';
    case NOT_FOUND = 'NOT_FOUND';
    case MISMATCH = 'MISMATCH';
    case OCR_FAILED = 'OCR_FAILED';
    case TIMEOUT = 'TIMEOUT';
    case UNAVAILABLE = 'UNAVAILABLE';
}
