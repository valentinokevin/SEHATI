<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationMethod: string
{
    case MOCK_OCR = 'MOCK_OCR';
    case GUARDIAN = 'GUARDIAN';
}
