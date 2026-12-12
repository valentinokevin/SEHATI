<?php

declare(strict_types=1);
namespace App\Policies;
use App\Models\{User, Appointment};
use App\Services\Auth\ResourceScope;
final class AppointmentPolicy
{
    public function __construct(private ResourceScope $scope) {}
    public function view(User $user, Appointment $appointment): bool
    { return $appointment->exists && $this->scope->appointments($user)->whereKey($appointment->getKey())->exists(); }
    public function session(User $user, Appointment $appointment): bool { return $this->view($user, $appointment); }
}
