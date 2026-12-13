<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\DeviceStatus;
use App\Enums\DeviceType;

class Device extends Model
{
    use HasApiTokens;

    protected $table = 'devices';
    protected $primaryKey = 'id';
    protected $keyType = 'int';
    public $incrementing = true;
    protected $guarded = ['*'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'kiosk_id' => 'integer',
            'device_type' => DeviceType::class,
            'status' => DeviceStatus::class,
            'is_authorized' => 'boolean',
            'last_seen_at' => 'immutable_datetime',
            'simulated' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id', 'id');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class, 'device_id', 'id');
    }

    public function synchronizationRecords(): HasMany
    {
        return $this->hasMany(SynchronizationRecord::class, 'device_id', 'id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_device_id', 'id');
    }
}
