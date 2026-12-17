<?php

declare(strict_types=1);

namespace App\Services\Screening;

use App\Services\Identity\IdentityRules as Time;
use App\Services\Kiosk\Operations;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Measurement\Attempts;
use Illuminate\Support\Facades\DB;

final readonly class Usage
{
    private function __construct(public object $session, public object $source, public object $patient,
        public IdentityProof $proof, public ?object $visit, public ?object $decision, public ?object $day) {}

    /** Attach rows written by the acceptance operation under the current graph locks. */
    public function accepted(string $visit, string $consent): self
    {
        Guard::require(DB::transactionLevel() > 0 && $this->visit === null && $this->decision === null, 503);
        $row = DB::table('visits')->where('id', $visit)->where('patient_profile_id', $this->patient->id)->first();
        $decision = DB::table('consents')->where('id', $consent)->where('visit_id', $visit)
            ->where('kiosk_session_id', $this->session->id)->first();
        Guard::require($row && $decision, 503);

        return new self($this->session, $this->source, $this->patient, $this->proof, $row, $decision, $this->day);
    }

    public function transferred(): bool
    {
        return $this->session->id !== $this->source->id;
    }

    public static function lock(int $actor, string $op, string $id, ?string $visitId): self
    {
        return self::graph($actor, $op, $id, $visitId);
    }

    /** Shared clinical graph only. Callers must separately authorize their principal. */
    public static function measurement(string $id, string $visit, ?int $reader = null): self
    {
        Guard::require(DB::transactionLevel() > 0, 503);
        $graph = self::graph(null, 'measurement', $id, $visit, $reader);
        Guard::require($graph->visit?->status === 'IN_PROGRESS' && $graph->decision
            && $graph->visit->started_at && Time::epoch($graph->decision->decided_at) <= Time::epoch($graph->visit->started_at)
            && Time::epoch($graph->visit->started_at) <= now()->timestamp, 403);
        Guard::require(DB::table('audit_logs')->where('correlation_id', $id)->where('action', 'VISIT_STARTED')
            ->where('actor_type', 'HUMAN')->where('actor_user_id', $graph->patient->user_id)
            ->where('resource_type', 'visit')->where('resource_id', $visit)->where('occurred_at', $graph->visit->started_at)->exists(), 403);

        return $graph;
    }

    /** Read an accepted early Visit without granting measurement authority. */
    public static function assessment(string $id, string $visit, int $reader): self
    {
        Guard::require(DB::transactionLevel() > 0, 503);
        if (DB::table('visits')->where('id', $visit)->value('status') === 'IN_PROGRESS') {
            return self::measurement($id, $visit, $reader);
        }
        $graph = self::graph(null, 'assessment', $id, $visit, $reader);
        Guard::require($graph->visit?->status === 'PENDING' && $graph->decision && !$graph->visit->started_at, 403);

        return $graph;
    }

    private static function graph(?int $actor, string $op, string $id, ?string $visitId, ?int $reader = null): self
    {
        $staff = in_array($op, ['handover', 'codes'], true);
        $recovery = in_array($op, ['cancel', 'withdraw', 'handover', 'abandon'], true);
        $kid = DB::table('kiosk_sessions')->where('id', $id)->value('kiosk_id');
        $k = DB::table('kiosks')->where('id', $kid)->lockForUpdate()->first();
        Guard::require((bool) $k, 403);
        $links = DB::table('audit_logs')->where('correlation_id', $id)->where('action', 'SCREENING_TRANSFERRED')
            ->where('resource_type', 'kiosk_session')->where('actor_type', 'HUMAN')->get();
        Guard::require($links->count() <= 1, 409);
        $link = $links->first();
        $sourceId = $link?->resource_id ?? $id;
        $sessions = DB::table('kiosk_sessions')->where('kiosk_id', $kid)->whereIn('id', [$sourceId, $id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $s = $sessions->get($id);
        $source = $sessions->get($sourceId);
        Guard::require($s && $source && $s->kind === 'SCREENING' && ! $s->appointment_id && $s->patient_profile_id
            && $source->patient_profile_id === $s->patient_profile_id && Time::epoch($s->opened_at) <= now()->timestamp, 403);
        Guard::require($link || in_array($op, ['bind', 'codes', 'handover'], true), 403);
        $uid = DB::table('patient_profiles')->where('id', $s->patient_profile_id)->value('user_id');
        $issuer = $source->opened_by_user_id;
        $users = DB::table('users')->whereIn('id', [$actor, $issuer, $uid, $reader])->orderBy('id')->lock('for no key update')->get()->keyBy('id');
        $owner = $users->get($uid);
        Guard::require($owner && ($op === 'handover' || $owner->role === 'WARGA') && ($staff ? $users->get($actor)?->role === 'KADER' : ($actor === null || $actor === $uid)), 403);
        if ($op !== 'withdraw') {
            Guard::require(! $s->closed_at, 409);
        }
        if ($link) {
            Guard::require($sourceId !== $id && $link->actor_user_id === $uid && $s->opened_by_user_id === $uid
                && $source->closed_by_user_id === $uid && $source->close_reason === 'HANDOVER' && $source->handover_note === 'SELF_SCREENING_TRANSFER'
                && $source->closed_at === $s->opened_at, 403);
        }
        $patient = DB::table('patient_profiles')->where('user_id', $uid)->where('id', $s->patient_profile_id)->lock('for no key update')->first();
        Guard::require((bool) $patient, 403);
        if ($op === 'handover') {
            Operations::assigned($kid, $actor);
        }
        if (! $recovery) {
            Guard::require($users->get($issuer)?->role === 'KADER' && (! $staff || $actor === $issuer), 403);
            Operations::assigned($kid, $issuer);
            Guard::require($k->status === 'ACTIVE', 409);
            Operations::exclusive($patient->id, $id);
        }
        $day = $recovery ? null : Operations::calendar($kid);
        Guard::require(! $visitId || $visitId === $s->visit_id, 403);
        $v = null;
        if ($s->visit_id) {
            $v = DB::table('visits')->where('id', $s->visit_id)->lockForUpdate()->first();
            Guard::require($v && $v->patient_profile_id === $patient->id && $v->kiosk_id === $kid
                && ! DB::table('kiosk_sessions')->where('id', '<>', $id)->where('kind', 'SCREENING')->where('visit_id', $v->id)->exists(), 409);
            $consultationHandover = $op === 'withdraw' && $s->close_reason === 'HANDOVER'
                && $s->handover_note === 'CONSULTATION_HANDOVER';
            Guard::require($s->closed_at ? $consultationHandover || in_array($v->status, ['CANCELLED', 'COMPLETED'], true)
                : in_array($v->status, ['PENDING', 'IN_PROGRESS'], true), 409);
        }
        $proof = IdentityProof::lock($source, $patient, $owner, $recovery);
        $decision = null;
        if ($link) {
            $rows = DB::table('consents')->where('kiosk_session_id', $id)->orderBy('id')->lockForUpdate()->get();
            Guard::require($rows->count() === ($v ? 1 : 0), 409);
            if ($v) {
                $decision = $rows->first();
                Guard::require($decision->purpose === 'SCREENING' && $decision->policy_version === Routine::POLICY && $decision->accepted
                    && $decision->actor_user_id === $uid && $decision->consenter_user_id === $uid && $decision->consenter_capacity === 'SELF'
                    && $decision->patient_profile_id === $patient->id && $decision->visit_id === $v->id && ! $decision->revoked_at
                    && Time::epoch($s->opened_at) <= Time::epoch($decision->decided_at)
                    && Time::epoch($decision->decided_at) === Time::epoch($v->created_at)
                    && Time::epoch($decision->decided_at) <= now()->timestamp
                    && DB::table('audit_logs')->where('action', 'SCREENING_ACCEPTED')->where('actor_user_id', $uid)
                        ->where('correlation_id', $id)->where('resource_id', $decision->id)->where('resource_type', 'consent')->exists(), 409);
            }
        }

        return new self($s, $source, $patient, $proof, $v, $decision, $day);
    }

    public function admissionOpen(): bool
    {
        return Operations::available($this->day)
            && Time::serviceDate(Time::epoch($this->session->opened_at)) === $this->day->service_date;
    }

    public function admission(): void
    {
        Guard::require($this->admissionOpen(), 409);
        if (! $this->transferred()) {
            Guard::require(now()->timestamp < Time::epoch($this->proof->verification->expires_at), 409);
        }
    }

    public function release(int $actor, ?string $note = null): string
    {
        $id = $this->session->id;
        $now = Time::stamp(now()->timestamp);
        Guard::require(DB::table('kiosk_sessions')->where('id', $id)->whereNull('closed_at')->update(['closed_at' => $now,
            'closed_by_user_id' => $actor, 'close_reason' => $note ? 'HANDOVER' : 'CANCELLED', 'handover_note' => $note, 'updated_at' => $now]) === 1, 409);
        Attempts::cancelOpen($this, $actor);
        ScreeningAudit::record($actor, $id, $note ? 'SCREENING_HANDOVER' : 'SCREENING_RELEASED', $id);

        return $now;
    }

    public function resolve(int $actor, string $op, string $reason): array
    {
        $id = $this->session->id;
        $stamp = Time::stamp(now()->timestamp);
        if ($op === 'withdraw') {
            Guard::require((bool) $this->decision, 409);
            Guard::require(DB::table('consents')->where('id', $this->decision->id)->whereNull('revoked_at')
                ->update(['revoked_at' => $stamp, 'updated_at' => $stamp]) === 1, 409);
            ScreeningAudit::record($actor, $id, 'SCREENING_WITHDRAWN', $this->decision->id);
            if ($this->session->closed_at) {
                Attempts::cancelOpen($this, $actor);
            }
        }
        if ($op === 'abandon') {
            Guard::require(! $this->visit, 409);
        }
        if (! $this->session->closed_at) {
            if ($this->visit) {
                $vid = $this->visit->id;
                Guard::require(DB::table('visits')->where('id', $vid)->whereIn('status', ['PENDING', 'IN_PROGRESS'])
                    ->update(['status' => 'CANCELLED', 'cancellation_reason' => $reason, 'cancelled_at' => $stamp, 'updated_at' => $stamp]) === 1, 409);
                ScreeningAudit::record($actor,$id,'VISIT_CANCELLED',$vid);
            }
            $this->release($actor,$op === 'handover' ? $reason : null);
        }

        return ['context_id' => $id, 'released' => true, 'withdrawn' => $op === 'withdraw'];
    }
}
