<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Enums\Role;

class User extends Authenticatable
{
    use HasFactory, HasApiTokens;

    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $keyType = 'int';
    public $incrementing = true;
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'password' => 'hashed',
            'role' => Role::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function patientProfile(): HasOne
    {
        return $this->hasOne(PatientProfile::class, 'user_id', 'id');
    }

    public function kaderAssignments(): HasMany
    {
        return $this->hasMany(KaderAssignment::class, 'user_id', 'id');
    }

    public function doctorVisitRecords(): HasMany
    {
        return $this->hasMany(Visit::class, 'doctor_user_id', 'id');
    }

    public function doctorProfile(): HasOne
    {
        return $this->hasOne(DoctorProfile::class, 'user_id', 'id');
    }

    public function recordedByPatientHealthProfileRecords(): HasMany
    {
        return $this->hasMany(PatientHealthProfile::class, 'recorded_by_user_id', 'id');
    }

    public function bookedByAppointmentRecords(): HasMany
    {
        return $this->hasMany(Appointment::class, 'booked_by_user_id', 'id');
    }

    public function cancelledByAppointmentRecords(): HasMany
    {
        return $this->hasMany(Appointment::class, 'cancelled_by_user_id', 'id');
    }

    public function openedByKioskSessionRecords(): HasMany
    {
        return $this->hasMany(KioskSession::class, 'opened_by_user_id', 'id');
    }

    public function closedByKioskSessionRecords(): HasMany
    {
        return $this->hasMany(KioskSession::class, 'closed_by_user_id', 'id');
    }

    public function actorConsentRecords(): HasMany
    {
        return $this->hasMany(Consent::class, 'actor_user_id', 'id');
    }

    public function consenterConsentRecords(): HasMany
    {
        return $this->hasMany(Consent::class, 'consenter_user_id', 'id');
    }

    public function actorIdentityVerificationRecords(): HasMany
    {
        return $this->hasMany(IdentityVerification::class, 'actor_user_id', 'id');
    }

    public function guardianPatientGuardianRecords(): HasMany
    {
        return $this->hasMany(PatientGuardian::class, 'guardian_user_id', 'id');
    }

    public function verifiedByPatientGuardianRecords(): HasMany
    {
        return $this->hasMany(PatientGuardian::class, 'verified_by_user_id', 'id');
    }

    public function recordedByVisitSymptomRecords(): HasMany
    {
        return $this->hasMany(VisitSymptom::class, 'recorded_by_user_id', 'id');
    }

    public function recordedByMeasurementRecords(): HasMany
    {
        return $this->hasMany(Measurement::class, 'recorded_by_user_id', 'id');
    }

    public function requestedByAssistanceRequestRecords(): HasMany
    {
        return $this->hasMany(AssistanceRequest::class, 'requested_by_user_id', 'id');
    }

    public function acknowledgedByAssistanceRequestRecords(): HasMany
    {
        return $this->hasMany(AssistanceRequest::class, 'acknowledged_by_user_id', 'id');
    }

    public function resolvedByAssistanceRequestRecords(): HasMany
    {
        return $this->hasMany(AssistanceRequest::class, 'resolved_by_user_id', 'id');
    }

    public function actorAuditLogRecords(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id', 'id');
    }
}
