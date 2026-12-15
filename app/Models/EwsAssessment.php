<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\Completeness;
use App\Enums\EvaluationStatus;
use App\Enums\EwsLevel;

class EwsAssessment extends Model
{
    use HasUuids;

    protected $table = 'ews_assessments';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    public const UPDATED_AT = null;
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'visit_id' => 'string',
            'revision' => 'integer',
            'completeness' => Completeness::class,
            'evaluation_status' => EvaluationStatus::class,
            'level' => EwsLevel::class,
            'input_snapshot' => 'object',
            'missing_data' => 'array',
            'clinical_validation' => 'boolean',
            'assessed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function ewsFindings(): HasMany
    {
        return $this->hasMany(EwsFinding::class, 'ews_assessment_id', 'id');
    }
}
