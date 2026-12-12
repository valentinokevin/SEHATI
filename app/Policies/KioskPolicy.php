<?php

declare(strict_types=1);
namespace App\Policies;
use App\Models\{User, Kiosk};
use App\Services\Auth\ResourceScope;
final class KioskPolicy
{
    public function __construct(private ResourceScope $scope) {}
    public function operate(User $user, Kiosk $kiosk): bool
    { return $kiosk->exists && $this->scope->kiosks($user)->whereKey($kiosk->getKey())->exists(); }
    public function assistance(User $user, Kiosk $kiosk): bool { return $this->operate($user, $kiosk); }
}
