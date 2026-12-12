<?php

declare(strict_types=1);

namespace App\Enums;

enum ConsenterCapacity: string
{
    case SELF = 'SELF';
    case GUARDIAN = 'GUARDIAN';
    case RECORDED_SUBJECT = 'RECORDED_SUBJECT';
}
