<?php

declare(strict_types=1);

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Visit extends Model {
    use HasUuids;
    protected $guarded=['*'];
    public function patientProfile() { return $this->belongsTo(PatientProfile::class); }
    public function kiosk() { return $this->belongsTo(Kiosk::class); }
    protected function casts(): array { return ['started_at'=>'immutable_datetime','completed_at'=>'immutable_datetime','status'=>\App\Enums\ScreeningStatus::class]; }
}
