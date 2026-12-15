<?php

declare(strict_types=1);
namespace App\Services\Auth;

use App\Enums\Role;
use Illuminate\Http\Request;

final class PortalLogin
{
    public static function forGuest(Request $request): string
    {
        return $request->is('warga/*') ? 'warga.login' : 'login';
    }

    public static function forRole(Role $role): string
    {
        return $role === Role::WARGA ? 'warga.login' : 'login';
    }
}
