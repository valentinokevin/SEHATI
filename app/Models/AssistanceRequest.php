<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\AssistanceStatus;

class AssistanceRequest extends Model
{
    use HasUuids;

    protected $table = 'assistance_requests';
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
            'kiosk_id' => 'integer',
            'kiosk_session_id' => 'string',
            'visit_id' => 'string',
            'requested_by_user_id' => 'integer',
            'acknowledged_by_user_id' => 'integer',
            'resolved_by_user_id' => 'integer',
            'status' => AssistanceStatus::class,
            'requested_at' => 'immutable_datetime',
            'received_at' => 'immutable_datetime',
            'acknowledged_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id', 'id');
    }

    public function kioskSession(): BelongsTo
    {
        return $this->belongsTo(KioskSession::class, 'kiosk_session_id', 'id');
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id', 'id');
    }

    public function acknowledgedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by_user_id', 'id');
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id', 'id');
    }
}
