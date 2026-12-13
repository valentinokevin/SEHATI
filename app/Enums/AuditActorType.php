<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditActorType: string
{
    case HUMAN = 'HUMAN';
    case DEVICE = 'DEVICE';
    case SYSTEM = 'SYSTEM';
}
