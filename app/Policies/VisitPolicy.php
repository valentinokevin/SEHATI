<?php

declare(strict_types=1);

namespace App\Policies;
use App\Models\User;
use App\Models\Visit;
use App\Enums\Role;
class VisitPolicy {
    public function view(User $user, Visit $visit): bool {
        return match ($user->role) {
            Role::WARGA => (int) $visit->patientProfile?->user_id === (int) $user->id,
            Role::DOKTER => (int) $visit->doctor_user_id === (int) $user->id,
            Role::KADER => false, // deny until active-session and assignment checks are implemented
        };
    }
    public function review(User $user, Visit $visit): bool { return $user->role===Role::DOKTER && $this->view($user,$visit); }
}
