<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class SessionSecurity
{
    public const IDLE_SECONDS = 900;
    public const HISTORY_SECONDS = 300;
    public const ACTIVE = 'sehati.auth.active';
    public const HISTORY = 'sehati.auth.history';

    public static function marker(User $user): array
    {
        return ['user_id' => (string) $user->getAuthIdentifier(),
            'role' => $user->role->value, 'at' => now()->timestamp];
    }

    private static function valid(mixed $marker, User $user, int $seconds): bool
    {
        $now = now()->timestamp;
        return is_array($marker)
            && (string) $user->getAuthIdentifier() !== ''
            && ($marker['user_id'] ?? null) === (string) $user->getAuthIdentifier()
            && ($marker['role'] ?? null) === $user->role->value
            && is_int($marker['at'] ?? null)
            && $marker['at'] <= $now && $now - $marker['at'] < $seconds;
    }

    public static function start(Request $request, User $user): void
    {
        $request->session()->forget(self::HISTORY);
        self::touch($request, $user);
    }

    public static function active(Request $request, User $user): bool
    {
        return self::valid($request->session()->get(self::ACTIVE), $user, self::IDLE_SECONDS);
    }

    public static function touch(Request $request, User $user): void
    {
        $request->session()->put(self::ACTIVE, self::marker($user));
    }

    public static function historyConfirmed(Request $request, User $user): bool
    {
        $marker = $request->session()->get(self::HISTORY);
        return self::valid($marker, $user, self::HISTORY_SECONDS)
            && ($marker['session'] ?? null) === hash('sha256', $request->session()->getId());
    }

    public static function confirmHistory(Request $request, User $user): void
    {
        $request->session()->regenerate(true);
        $request->session()->put(self::HISTORY, self::marker($user) + ['session' => hash('sha256', $request->session()->getId())]);
        self::touch($request, $user);
    }

    public static function end(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
