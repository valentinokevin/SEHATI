<?php

declare(strict_types=1);
namespace App\Services\Auth;

use App\Models\Device;
use Database\Seeders\SeedSafety;
use Laravel\Sanctum\NewAccessToken;
use InvalidArgumentException;
use RuntimeException;

/** Trusted internal provisioning only; never expose this as a human or device API. */
final class DeviceTokenService
{
    public const MEASURE = 'iot:measurements:write';
    public const SYNC = 'sync:events:write';
    public const MAX_MINUTES = 1440;

    public static function allowedAbilities(Device $device): array
    {
        return $device->device_type->value === 'GATEWAY' ? [self::MEASURE, self::SYNC] : [self::MEASURE];
    }

    public static function tokenName(Device $device): string
    {
        // Bind credential to the kiosk at issuance. Reassignment requires a new token.
        return 'sehati:kiosk:'.$device->kiosk_id;
    }

    public static function validAbilities(Device $device, mixed $abilities): bool
    {
        if (!is_array($abilities) || !array_is_list($abilities) || $abilities === []) return false;
        foreach ($abilities as $ability) {
            if (!is_string($ability) || !in_array($ability, self::allowedAbilities($device), true)) return false;
        }
        return count(array_unique($abilities)) === count($abilities);
    }

    public function issue(int $deviceId, array $abilities, int $minutes = 60): NewAccessToken
    {
        $db = SeedSafety::accounts(); // local/testing, actual dedicated PostgreSQL identity checked
        if ($minutes < 1 || $minutes > self::MAX_MINUTES) throw new InvalidArgumentException('Invalid token lifetime.');
        return $db->transaction(function () use ($deviceId, $abilities, $minutes): NewAccessToken {
            $device = Device::query()->lockForUpdate()->find($deviceId);
            if (!$device || !$device->is_authorized || !$device->simulated) throw new RuntimeException('Device is not eligible for provisioning.');
            if (!self::validAbilities($device, $abilities)) throw new InvalidArgumentException('Invalid device abilities.');
            return $device->createToken(self::tokenName($device), $abilities, now()->addMinutes($minutes));
        });
    }

    public function revoke(int $deviceId, int $tokenId): bool
    {
        $db = SeedSafety::accounts();
        return $db->transaction(function () use ($deviceId, $tokenId): bool {
            $device = Device::query()->lockForUpdate()->find($deviceId);
            return $device !== null && $device->tokens()->whereKey($tokenId)->delete() === 1;
        });
    }
}
