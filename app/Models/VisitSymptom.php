<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitSymptom extends Model
{
    protected $table = 'visit_symptoms';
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
            'visit_id' => 'string',
            'recorded_by_user_id' => 'integer',
            'revision' => 'integer',
            'onset_at' => 'immutable_datetime',
            'symptoms' => 'object',
            'danger_signs' => 'object',
            'observed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id', 'id');
    }
}
