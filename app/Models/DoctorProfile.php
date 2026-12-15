<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DoctorProfile extends Model
{
    protected $table = 'doctor_profiles';
    protected $primaryKey = 'user_id';
    protected $keyType = 'int';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function doctorAvailabilitySlots(): HasMany
    {
        return $this->hasMany(DoctorAvailabilitySlot::class, 'doctor_user_id', 'user_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'doctor_user_id', 'user_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'doctor_user_id', 'user_id');
    }

    public function consultationRecords(): HasMany
    {
        return $this->hasMany(ConsultationRecord::class, 'doctor_user_id', 'user_id');
    }

    public function doctorReviews(): HasMany
    {
        return $this->hasMany(DoctorReview::class, 'doctor_user_id', 'user_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'doctor_user_id', 'user_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'doctor_user_id', 'user_id');
    }
}
