<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\Role;
use App\Models\{Appointment, Kiosk, PatientProfile, User, Visit};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Authorization queries only: no state transitions, writes or response serialization. */
final class ResourceScope
{
    private function actor(User $user): bool
    {
        return $user->exists && $user->getKey() !== null
            && DB::table('users')->where('id', $user->getKey())
                ->where('role', $user->role->value)->exists();
    }

    public function patients(User $user): Builder
    {
        $query = PatientProfile::query();
        if (!$this->actor($user) || $user->role !== Role::WARGA) return $query->whereRaw('1=0');
        $id = $user->getKey();
        $now = now()->toIso8601String();
        return $query->where(function ($q) use ($id, $now) {
            $q->where('patient_profiles.user_id', $id)->orWhereExists(function ($g) use ($id, $now) {
                $g->selectRaw('1')->from('patient_guardians as g')
                    ->join('consents as c', 'c.id', '=', 'g.consent_id')
                    ->join('users as verifier', 'verifier.id', '=', 'g.verified_by_user_id')
                    ->join('kiosk_sessions as consent_session', 'consent_session.id', '=', 'c.kiosk_session_id')
                    ->whereColumn('consent_session.patient_profile_id', 'g.patient_profile_id')
                    ->whereColumn('g.patient_profile_id', 'patient_profiles.id')
                    ->where('g.guardian_user_id', $id)->whereNull('g.revoked_at')
                    ->where('g.verified_at', '<=', $now)
                    ->where('verifier.role', Role::KADER->value)
                    ->whereColumn('c.patient_profile_id', 'g.patient_profile_id')
                    ->whereColumn('c.consenter_user_id', 'g.guardian_user_id')
                    ->whereColumn('c.actor_user_id', 'g.verified_by_user_id')
                    ->where('c.purpose', 'GUARDIAN')->where('c.consenter_capacity', 'GUARDIAN')
                    ->where('c.accepted', true)->whereNull('c.revoked_at')
                    ->whereColumn('c.decided_at', '<=', 'g.verified_at');
            });
        });
    }

    public function kiosks(User $user): Builder
    {
        $query = Kiosk::query();
        if (!$this->actor($user) || $user->role !== Role::KADER) return $query->whereRaw('1=0');
        return $query->whereExists(function ($q) use ($user) {
            $q->selectRaw('1')->from('kader_assignments as ka')->whereColumn('ka.kiosk_id', 'kiosks.id')
                ->where('ka.user_id', $user->getKey())->where('ka.is_active', true);
        });
    }

    public function visits(User $user): Builder
    {
        $query = Visit::query();
        if (!$this->actor($user)) return $query->whereRaw('1=0');
        return match ($user->role) {
            Role::WARGA => $query->whereIn('visits.patient_profile_id', $this->patients($user)->select('patient_profiles.id')),
            Role::DOKTER => $query->where('visits.doctor_user_id', $user->getKey())
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('doctor_profiles as dp')
                    ->whereColumn('dp.user_id', 'visits.doctor_user_id')->where('dp.is_active', true)),
            Role::KADER => $query->whereIn('visits.kiosk_id', $this->kiosks($user)->where('kiosks.status', 'ACTIVE')->select('kiosks.id'))
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('kiosk_sessions as ks')
                    ->whereColumn('ks.kiosk_id', 'visits.kiosk_id')
                    ->whereColumn('ks.visit_id', 'visits.id')
                    ->whereColumn('ks.patient_profile_id', 'visits.patient_profile_id')
                    ->where('ks.kind', 'SCREENING')->whereNull('ks.closed_at')
                    ->where('ks.opened_at', '<=', now()->toIso8601String())),
        };
    }

    /** History reauthentication is a separate web middleware; KADER has no history list. */
    public function history(User $user): Builder
    {
        $query = $this->visits($user);
        return $user->role === Role::KADER ? $query->whereRaw('1=0') : $query;
    }

    public function appointments(User $user): Builder
    {
        $query = Appointment::query();
        if (!$this->actor($user) || $user->role === Role::KADER) return $query->whereRaw('1=0');
        $query->whereIn('appointments.visit_id', $this->visits($user)->select('visits.id'));
        if ($user->role === Role::DOKTER) $query->where('appointments.doctor_user_id', $user->getKey());
        return $query;
    }

    public function visitAllowed(User $user, mixed $id): bool
    {
        return is_string($id) && Str::isUuid($id) && $this->visits($user)->whereKey($id)->exists();
    }

    public function activePatientAtKiosk(User $user, string $patient, int $kiosk): bool
    {
        if (!Str::isUuid($patient) || $user->role !== Role::KADER ||
            !$this->kiosks($user)->where('kiosks.status', 'ACTIVE')->whereKey($kiosk)->exists()) return false;
        return DB::table('kiosk_sessions')->where('kiosk_id', $kiosk)->where('patient_profile_id', $patient)
            ->where('kind', 'SCREENING')->whereNull('closed_at')->where('opened_at', '<=', now()->toIso8601String())->exists();
    }
}
