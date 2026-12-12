<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\AuditActorType;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    protected $primaryKey = 'id';
    protected $keyType = 'int';
    public $incrementing = true;
    protected $guarded = ['*'];
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'actor_type' => AuditActorType::class,
            'actor_user_id' => 'integer',
            'actor_device_id' => 'integer',
            'correlation_id' => 'string',
            'occurred_at' => 'immutable_datetime',
            'metadata' => 'object',
        ];
    }

    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id', 'id');
    }

    public function actorDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'actor_device_id', 'id');
    }
}
