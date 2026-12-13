<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientHealthProfile extends Model
{
    protected $table = 'patient_health_profiles';
    protected $primaryKey = 'id';
    protected $keyType = 'int';
    public $incrementing = true;
    protected $guarded = ['*'];
    public const UPDATED_AT = null;
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'patient_profile_id' => 'string',
            'recorded_by_user_id' => 'integer',
            'version' => 'integer',
            'conditions' => 'array',
            'routine_medications' => 'array',
            'allergies' => 'array',
            'special_conditions' => 'array',
            'is_pregnant' => 'boolean',
            'is_postpartum' => 'boolean',
            'oxygen_target_min' => 'decimal:2',
            'oxygen_target_max' => 'decimal:2',
            'recorded_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function patientProfile(): BelongsTo
    {
        return $this->belongsTo(PatientProfile::class, 'patient_profile_id', 'id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id', 'id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'patient_health_profile_id', 'id');
    }
}
