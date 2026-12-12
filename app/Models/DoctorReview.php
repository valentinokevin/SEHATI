<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\ReviewStatus;

class DoctorReview extends Model
{
    use HasUuids;

    protected $table = 'doctor_reviews';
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
            'doctor_user_id' => 'integer',
            'prior_review_id' => 'string',
            'revision' => 'integer',
            'status' => ReviewStatus::class,
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'doctor_user_id', 'user_id');
    }

    public function priorReview(): BelongsTo
    {
        return $this->belongsTo(DoctorReview::class, 'prior_review_id', 'id');
    }

    public function subsequentReviews(): HasMany
    {
        return $this->hasMany(DoctorReview::class, 'prior_review_id', 'id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'doctor_review_id', 'id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'doctor_review_id', 'id');
    }
}
