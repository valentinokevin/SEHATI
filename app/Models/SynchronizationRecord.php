<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\RmeStatus;
use App\Enums\SyncStatus;

class SynchronizationRecord extends Model
{
    use HasUuids;

    protected $table = 'synchronization_records';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $hidden = ['payload_hash'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'visit_id' => 'string',
            'device_id' => 'integer',
            'original_at' => 'immutable_datetime',
            'received_at' => 'immutable_datetime',
            'sync_status' => SyncStatus::class,
            'synced_at' => 'immutable_datetime',
            'attempt_count' => 'integer',
            'last_attempt_at' => 'immutable_datetime',
            'rme_status' => RmeStatus::class,
            'rme_attempt_count' => 'integer',
            'rme_last_attempt_at' => 'immutable_datetime',
            'rme_accepted_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id', 'id');
    }
}
