<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\Connectivity;
use App\Enums\KioskStatus;

class Kiosk extends Model
{
    protected $table = 'kiosks';
    protected $primaryKey = 'id';
    protected $keyType = 'int';
    public $incrementing = true;
    protected $guarded = ['*'];
    // Preserve the offset for connectivity_observed_at; legacy timestamps use UTC inputs.
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'status' => KioskStatus::class,
            'connectivity' => Connectivity::class,
            'connectivity_observed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function kaderAssignments(): HasMany
    {
        return $this->hasMany(KaderAssignment::class, 'kiosk_id', 'id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'kiosk_id', 'id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'kiosk_id', 'id');
    }

    public function kioskServiceDays(): HasMany
    {
        return $this->hasMany(KioskServiceDay::class, 'kiosk_id', 'id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'kiosk_id', 'id');
    }

    public function kioskSessions(): HasMany
    {
        return $this->hasMany(KioskSession::class, 'kiosk_id', 'id');
    }

    public function assistanceRequests(): HasMany
    {
        return $this->hasMany(AssistanceRequest::class, 'kiosk_id', 'id');
    }
}
