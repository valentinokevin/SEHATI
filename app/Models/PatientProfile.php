<?php

declare(strict_types=1);

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class PatientProfile extends Model { use HasUuids; protected $guarded=['*']; protected function casts(): array { return ['birth_date'=>'immutable_date']; } }
