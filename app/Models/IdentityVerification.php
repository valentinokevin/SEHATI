<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\IdentityStatus;
use App\Enums\VerificationMethod;
use App\Enums\VerificationOutcome;

class IdentityVerification extends Model
{
    use HasUuids;

    protected $table = 'identity_verifications';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $hidden = ['fixture_key', 'synthetic_identity'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'patient_profile_id' => 'string',
            'actor_user_id' => 'integer',
            'kiosk_session_id' => 'string',
            'consent_id' => 'string',
            'method' => VerificationMethod::class,
            'status' => IdentityStatus::class,
            'outcome_code' => VerificationOutcome::class,
            'verified_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class, 'patient_profile_id', 'id');
    }

    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id', 'id');
    }

    public function kioskSession(): BelongsTo
    {
        return $this->belongsTo(KioskSession::class, 'kiosk_session_id', 'id');
    }

    public function consent(): BelongsTo
    {
        return $this->belongsTo(Consent::class, 'consent_id', 'id');
    }
}
