<?php

declare(strict_types=1);

namespace App\Services\Kiosk;

use App\Services\Identity\IdentityRules as Time;
use App\Services\Identity\IdentityServiceException;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\ScreeningAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Operations
{
    /** Caller holds the canonical patient write lock or owns a fresh insert.
     * Do not lock another kiosk's session while holding the patient lock. */
    public static function exclusive(string $patient, string $except): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException;
        }
        if (DB::table('kiosk_sessions')->where('patient_profile_id', $patient)->whereNull('closed_at')->where('id', '<>', $except)->exists()) {
            throw new IdentityServiceException(409);
        }
    }

    public static function assigned(int $kiosk, int $user): void
    {
        $row = DB::table('kader_assignments')->where('kiosk_id', $kiosk)->where('user_id', $user)->lockForUpdate()->first();
        Guard::require($row?->is_active === true, 403);
    }

    public static function calendar(int $kiosk): ?object
    {
        return DB::table('kiosk_service_days')->where('kiosk_id', $kiosk)->where('service_date', Time::serviceDate(now()->timestamp))->lockForUpdate()->first();
    }

    public static function available(?object $day, bool $activation = false): bool
    {
        $now = now('Asia/Jakarta');
        if (! $day || $day->service_date !== $now->toDateString() || $day->closure_reason !== null || ! $now->isWeekday()) {
            return false;
        }

        return $activation ? ($day->screening_enabled || $day->consultation_enabled) && $now->hour >= 8 && $now->hour < 16
            : $day->screening_enabled && Time::screeningHours($now->timestamp);
    }

    public static function run(int $actor, int $id, string $op): array
    {
        $k = DB::table('kiosks')->where('id', $id)->lockForUpdate()->first();
        Guard::require((bool) $k, 403);
        $open = DB::table('kiosk_sessions')->where('kiosk_id', $id)->whereNull('closed_at')->lockForUpdate()->first();
        Guard::require(DB::table('users')->where('id', $actor)->lockForUpdate()->first()?->role === 'KADER', 403);
        self::assigned($id, $actor);
        $day = self::calendar($id);
        if ($op === 'operations') {
            return ['kiosk_id' => $id, 'status' => $k->status, 'connectivity' => $k->connectivity, 'observed_at' => $k->connectivity_observed_at,
                'devices' => DB::table('devices')->where('kiosk_id', $id)->orderBy('id')->get(['device_type', 'status', 'is_authorized', 'simulated']),
                'occupancy' => $open?->kind ?? 'FREE', 'context_id' => $open?->id,
                'screening_enabled' => $day?->screening_enabled ?? false, 'consultation_enabled' => $day?->consultation_enabled ?? false,
                'closed' => $day === null || $day->closure_reason !== null || ! now('Asia/Jakarta')->isWeekday(),
                'activation_window' => self::available($day, true), 'screening_window' => self::available($day)];
        }
        Guard::require(! $open, 409);
        $activate = $op === 'activate';
        Guard::require($activate ? $k->status === 'INACTIVE' && self::available($day, true) : $op === 'close' && $k->status === 'ACTIVE', 409);
        $status = $activate ? 'ACTIVE' : 'INACTIVE';
        DB::table('kiosks')->where('id', $id)->update(['status' => $status, 'updated_at' => Time::stamp(now()->timestamp)]);
        ScreeningAudit::record($actor, (string) Str::uuid(), $activate ? 'KIOSK_ACTIVATED' : 'KIOSK_CLOSED', (string) $id);
        if ($activate) {
            Guard::require(self::available($day,true), 409);
        }

        return ['kiosk_id' => $id, 'status' => $status];
    }
}
