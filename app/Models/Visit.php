<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\ScreeningStatus;

class Visit extends Model
{
    use HasUuids;

    protected $table = 'visits';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'patient_profile_id' => 'string',
            'kiosk_id' => 'integer',
            'doctor_user_id' => 'integer',
            'status' => ScreeningStatus::class,
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'patient_health_profile_id' => 'integer',
            'screening_plan' => 'object',
            'cancelled_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class, 'patient_profile_id', 'id');
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id', 'id');
    }

    public function doctorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_user_id', 'id');
    }

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'doctor_user_id', 'user_id');
    }

    public function patientHealthProfile(): BelongsTo
    {
        return $this->belongsTo(PatientHealthProfile::class, 'patient_health_profile_id', 'id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'visit_id', 'id');
    }

    public function kioskSessions(): HasMany
    {
        return $this->hasMany(KioskSession::class, 'visit_id', 'id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class, 'visit_id', 'id');
    }

    public function scopeWithScreeningConsent(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->whereExists(fn ($consent) => $consent->selectRaw('1')->from('consents')
            ->whereColumn('consents.visit_id', 'visits.id')
            ->whereColumn('consents.patient_profile_id', 'visits.patient_profile_id')
            ->where('consents.purpose', 'SCREENING')->where('consents.accepted', true)
            ->whereNull('consents.revoked_at'));
    }

    public function visitSymptoms(): HasMany
    {
        return $this->hasMany(VisitSymptom::class, 'visit_id', 'id');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class, 'visit_id', 'id');
    }

    public function ewsAssessments(): HasMany
    {
        return $this->hasMany(EwsAssessment::class, 'visit_id', 'id');
    }

    public function assistanceRequests(): HasMany
    {
        return $this->hasMany(AssistanceRequest::class, 'visit_id', 'id');
    }

    public function doctorReviews(): HasMany
    {
        return $this->hasMany(DoctorReview::class, 'visit_id', 'id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'visit_id', 'id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'visit_id', 'id');
    }

    public function synchronizationRecords(): HasMany
    {
        return $this->hasMany(SynchronizationRecord::class, 'visit_id', 'id');
    }
}
