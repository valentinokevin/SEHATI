<?php

declare(strict_types=1);

namespace App\Enums;
enum SyncStatus: string {
    case LOCAL_SAVED = 'LOCAL_SAVED';
    case PENDING = 'PENDING';
    case SENDING = 'SENDING';
    case SYNCED = 'SYNCED';
    case FAILED = 'FAILED';
}
