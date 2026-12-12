<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\PrescriptionStatus;

class Prescription extends Model
{
    use HasUuids;

    protected $table = 'prescriptions';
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
            'doctor_review_id' => 'string',
            'doctor_user_id' => 'integer',
            'prior_prescription_id' => 'string',
            'version' => 'integer',
            'status' => PrescriptionStatus::class,
            'issued_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'simulated' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function doctorReview(): BelongsTo
    {
        return $this->belongsTo(DoctorReview::class, 'doctor_review_id', 'id');
    }

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'doctor_user_id', 'user_id');
    }

    public function priorPrescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'prior_prescription_id', 'id');
    }

    public function subsequentVersions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'prior_prescription_id', 'id');
    }

    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class, 'prescription_id', 'id');
    }
}
