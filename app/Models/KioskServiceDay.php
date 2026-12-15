<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class KioskServiceDay extends Model
{
    protected $table = 'kiosk_service_days';
    protected $primaryKey = 'id';
    protected $keyType = 'int';
    public $incrementing = true;
    protected $guarded = ['*'];
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'kiosk_id' => 'integer',
            'service_date' => 'immutable_date',
            'screening_enabled' => 'boolean',
            'consultation_enabled' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id', 'id');
    }

    /** Composite lookup; not an eager-loadable Eloquent relation. */
    public function appointmentsQuery(): Builder
    {
        return Appointment::query()->where('kiosk_id', $this->kiosk_id)
            ->where('service_date', $this->service_date?->toDateString());
    }
}
