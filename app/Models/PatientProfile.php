<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientProfile extends Model
{
    use HasUuids;

    protected $table = 'patient_profiles';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $hidden = ['synthetic_identity'];

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'user_id' => 'integer',
            'birth_date' => 'immutable_date',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'patient_profile_id', 'id');
    }

    public function patientHealthProfiles(): HasMany
    {
        return $this->hasMany(PatientHealthProfile::class, 'patient_profile_id', 'id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_profile_id', 'id');
    }

    public function kioskSessions(): HasMany
    {
        return $this->hasMany(KioskSession::class, 'patient_profile_id', 'id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class, 'patient_profile_id', 'id');
    }

    public function identityVerifications(): HasMany
    {
        return $this->hasMany(IdentityVerification::class, 'patient_profile_id', 'id');
    }

    public function patientGuardians(): HasMany
    {
        return $this->hasMany(PatientGuardian::class, 'patient_profile_id', 'id');
    }
}
