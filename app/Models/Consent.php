<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\ConsentPurpose;
use App\Enums\ConsenterCapacity;

class Consent extends Model
{
    use HasUuids;

    protected $table = 'consents';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'kiosk_session_id' => 'string',
            'actor_user_id' => 'integer',
            'consenter_user_id' => 'integer',
            'consenter_capacity' => ConsenterCapacity::class,
            'patient_profile_id' => 'string',
            'visit_id' => 'string',
            'purpose' => ConsentPurpose::class,
            'accepted' => 'boolean',
            'decided_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function kioskSession(): BelongsTo
    {
        return $this->belongsTo(KioskSession::class, 'kiosk_session_id', 'id');
    }

    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id', 'id');
    }

    public function consenterUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consenter_user_id', 'id');
    }

    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class, 'patient_profile_id', 'id');
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function identityVerifications(): HasMany
    {
        return $this->hasMany(IdentityVerification::class, 'consent_id', 'id');
    }

    public function patientGuardians(): HasMany
    {
        return $this->hasMany(PatientGuardian::class, 'consent_id', 'id');
    }
}
