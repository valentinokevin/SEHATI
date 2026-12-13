<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\{User, Visit};
use App\Services\Auth\ResourceScope;

final class VisitPolicy
{
    public function __construct(private ResourceScope $scope) {}
    public function view(User $user, Visit $visit): bool { return $visit->exists && $this->scope->visitAllowed($user, $visit->getKey()); }
    public function review(User $user, Visit $visit): bool { return $user->role === Role::DOKTER && $this->view($user, $visit); }
    public function prescribe(User $user, Visit $visit): bool { return $this->review($user, $visit); }
    public function refer(User $user, Visit $visit): bool { return $this->review($user, $visit); }
    public function readReview(User $user, Visit $visit): bool { return $user->role !== Role::KADER && $this->view($user, $visit); }
    public function manualMeasurement(User $user, Visit $visit): bool { return $user->role === Role::KADER && $this->view($user, $visit); }
    public function symptoms(User $user, Visit $visit): bool { return $user->role !== Role::DOKTER && $this->view($user, $visit); }
    public function assistance(User $user, Visit $visit): bool { return $this->symptoms($user, $visit); }
    public function book(User $user, Visit $visit): bool { return $this->symptoms($user, $visit); }
    public function history(User $user, Visit $visit): bool { return $user->role !== Role::KADER && $this->view($user, $visit); }
}
