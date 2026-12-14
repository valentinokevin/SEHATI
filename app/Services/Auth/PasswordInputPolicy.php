<?php

declare(strict_types=1);

namespace App\Services\Auth;

/** Shared input boundary for the existing bcrypt password store. */
final class PasswordInputPolicy
{
    public const MAX_BYTES = 72;

    public static function accepts(
        #[\SensitiveParameter] string $password
    ): bool {
        return $password !== ''
            && strlen($password) <= self::MAX_BYTES
            && !str_contains($password, "\0");
    }
}
