<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\MeasurementQuality;
use App\Enums\MeasurementSource;

class Measurement extends Model
{
    use HasUuids;

    protected $table = 'measurements';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $guarded = ['*'];
    protected $hidden = ['payload_hash'];
    public const UPDATED_AT = null;
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'string',
            'visit_id' => 'string',
            'device_id' => 'integer',
            'recorded_by_user_id' => 'integer',
            'prior_event_id' => 'string',
            'acquisition_id' => 'string',
            'value' => 'decimal:4',
            'source' => MeasurementSource::class,
            'quality' => MeasurementQuality::class,
            'measured_at' => 'immutable_datetime',
            'received_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id', 'id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id', 'id');
    }

    public function priorEvent(): BelongsTo
    {
        return $this->belongsTo(Measurement::class, 'prior_event_id', 'id');
    }

    public function retryEvents(): HasMany
    {
        return $this->hasMany(Measurement::class, 'prior_event_id', 'id');
    }
}
