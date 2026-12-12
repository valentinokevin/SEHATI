<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\AppointmentStatus;

class Appointment extends Model
{
    use HasUuids;

    protected $table = 'appointments';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'visit_id' => 'string',
            'patient_profile_id' => 'string',
            'kiosk_id' => 'integer',
            'doctor_user_id' => 'integer',
            'availability_slot_id' => 'integer',
            'service_date' => 'immutable_date',
            'booked_by_user_id' => 'integer',
            'cancelled_by_user_id' => 'integer',
            'start_at' => 'immutable_datetime',
            'end_at' => 'immutable_datetime',
            'status' => AppointmentStatus::class,
            'booked_at' => 'immutable_datetime',
            'joined_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'no_show_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class, 'patient_profile_id', 'id');
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id', 'id');
    }

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'doctor_user_id', 'user_id');
    }

    public function availabilitySlot(): BelongsTo
    {
        return $this->belongsTo(DoctorAvailabilitySlot::class, 'availability_slot_id', 'id');
    }

    public function bookedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by_user_id', 'id');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id', 'id');
    }

    public function kioskSessions(): HasMany
    {
        return $this->hasMany(KioskSession::class, 'appointment_id', 'id');
    }

    public function consultationRecords(): HasMany
    {
        return $this->hasMany(ConsultationRecord::class, 'appointment_id', 'id');
    }

    /** Composite lookup; not an eager-loadable Eloquent relation. */
    public function serviceDayQuery(): Builder
    {
        return KioskServiceDay::query()->where('kiosk_id', $this->kiosk_id)
            ->where('service_date', $this->service_date?->toDateString());
    }
}
