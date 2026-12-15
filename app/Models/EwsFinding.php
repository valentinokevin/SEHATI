<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\EwsLevel;

class EwsFinding extends Model
{
    protected $table = 'ews_findings';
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
            'ews_assessment_id' => 'string',
            'level' => EwsLevel::class,
            'evidence_snapshot' => 'object',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function ewsAssessment(): BelongsTo
    {
        return $this->belongsTo(EwsAssessment::class, 'ews_assessment_id', 'id');
    }
}
