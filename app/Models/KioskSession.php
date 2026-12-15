<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\KioskSessionCloseReason;
use App\Enums\KioskSessionKind;

class KioskSession extends Model
{
    use HasUuids;

    protected $table = 'kiosk_sessions';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'kiosk_id' => 'integer',
            'opened_by_user_id' => 'integer',
            'closed_by_user_id' => 'integer',
            'patient_profile_id' => 'string',
            'visit_id' => 'string',
            'appointment_id' => 'string',
            'kind' => KioskSessionKind::class,
            'opened_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'close_reason' => KioskSessionCloseReason::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id', 'id');
    }

    public function openedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_user_id', 'id');
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id', 'id');
    }

    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class, 'patient_profile_id', 'id');
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class, 'kiosk_session_id', 'id');
    }

    public function identityVerifications(): HasMany
    {
        return $this->hasMany(IdentityVerification::class, 'kiosk_session_id', 'id');
    }

    public function assistanceRequests(): HasMany
    {
        return $this->hasMany(AssistanceRequest::class, 'kiosk_session_id', 'id');
    }
}
