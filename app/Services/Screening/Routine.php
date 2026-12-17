<?php

declare(strict_types=1);

namespace App\Services\Screening;

use App\Services\Auth\SessionSecurity;
use App\Services\Identity\IdentityRules as Time;
use App\Services\Identity\IdentityServices;
use App\Services\Identity\IdentityTransactions;
use App\Services\Identity\PreVisitContextService;
use App\Services\Kiosk\Operations;
use App\Services\Patient\HealthProfileAccess;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Routine
{
    public const POLICY = 'screening-demo-v1';

    public const NOTICE = 'Saya menyetujui pemrosesan data simulasi keluhan, profil kesehatan, dan hasil pengukuran yang saya berikan untuk pelaksanaan skrining kesehatan dalam prototipe SEHATI. Saya memahami bahwa skrining ini merupakan simulasi, bukan diagnosis atau pengganti pemeriksaan tenaga kesehatan. Saya dapat menolak atau menarik persetujuan untuk pemrosesan rutin selanjutnya. Penarikan persetujuan tidak menghapus riwayat pemeriksaan yang telah tercatat. Permintaan bantuan tidak mensyaratkan persetujuan skrining rutin.';

    public function __construct(private HealthProfileAccess $health) {}

    public function execute(Request $r, string $op, array $data): array
    {
        IdentityTransactions::outside();
        $identity = IdentityServices::make(true);
        $actor = $identity->contexts->actor($r);
        $staff = in_array($op, ['operations', 'activate', 'close', 'handover', 'codes'], true);
        Guard::require($actor->role->value === ($staff ? 'KADER' : 'WARGA'), 403);
        if (in_array($op, ['resolve', 'confirm'], true)) {
            $args = [$r, $data['context_id'], $data['consent_id'], $data['verification_id']];
            if ($op === 'resolve') {
                return $identity->existingPatients->resolve(...$args);
            }
            $result = $identity->existingPatients->confirm(...[...$args, $data['patient_id'], true]);

            return ['patient_id' => $result['patient_id'], 'next_action' => 'BIND_SCREENING'];
        }

        $marker = null;
        $result = DB::transaction(function () use ($r, $op, $actor, $data, $identity, &$marker) {
            DB::statement("SET LOCAL lock_timeout = '3s'");
            $check = function () use ($r, $identity, $actor, $op) {
                Guard::require($identity->contexts->actor($r)->id === $actor->id, 401);
                if ($op === 'start') {
                    $this->health->history($r);
                }
            };
            $check();
            $uid = $actor->id;
            if (in_array($op, ['operations', 'activate', 'close'], true)) {
                $result = Operations::run($uid, (int) $r->route('kiosk'), $op);
                $check();

                return $result;
            }
            if ($op === 'context' && $r->session()->get(Binding::MARKER.'.session') !== hash('sha256', $r->session()->getId())) {
                $this->health->lockUsers($actor);
                // Locators only. No selection or authority is restored.
                $ids = DB::table('consents')->where('actor_user_id', $uid)->where('consenter_user_id', $uid)
                    ->where('consenter_capacity', 'SELF')->where('accepted', true)->whereNull('revoked_at')
                    ->where(fn ($q) => $q->where(fn ($q) => $q->where('purpose', 'IDENTITY')->where('policy_version', 'identity-demo-v1'))
                        ->orWhere(fn ($q) => $q->where('purpose', 'SCREENING')->where('policy_version', self::POLICY)))
                    ->orderBy('id')->get(['id', 'purpose', 'kiosk_session_id']);
                $check();

                return ['bound' => false, 'allowed_actions' => [], 'withdrawal_locators' => $ids];
            }
            $id = $r->route('context') ?? $data['context_id'] ?? $r->session()->get(Binding::MARKER.'.context');
            Guard::require(is_string($id) && Str::isUuid($id), 403);
            $recover = in_array($op, ['withdraw', 'cancel', 'handover', 'abandon'], true);
            // Recovery does not require a readable receipt. Serialize destruction before taking kiosk locks.
            $receipt = Binding::lock($id, $recover || $op === 'codes');
            $g = Usage::lock($uid, $op, $id, $r->route('visit'));
            $check();
            if ($recover) {
                $result = $g->resolve($uid, $op, $data['reason']);
                Binding::forget($id);
            } else {
                $admit = in_array($op, ['accept', 'start'], true) || (in_array($op, ['codes', 'bind'], true) && ! $g->transferred());
                if ($admit) {
                    $g->admission();
                }
                if ($op === 'codes') {
                    $result = Binding::issue($g, $uid);
                } elseif ($op === 'bind') {
                    if (! Binding::authorize($r, $g, $receipt, $data['binding_code'] ?? null, $identity->contexts)) {
                        $check();

                        return null;
                    }
                    $marker = Binding::bind($r, $g, $uid);
                    $result = $this->view($r, $g, $marker);
                } else {
                    $current = Binding::current($r, $g, $receipt);
                    $result = match ($op) {
                        'context' => $this->view($r, $g, $current),
                        'accept','decline' => $this->decide($g, $uid, $current, $data),
                        'start' => VisitCare::start($g, $uid, $data),
                        'symptoms' => $this->append($g, $uid, $data),
                    };
                }
                if (in_array($op, ['accept','start','symptoms'], true) && $g->visit && ($op !== 'start' || $result['status'] === 'IN_PROGRESS')) {
                    \App\Services\EWS\Assessments::refresh($g);
                }
                if ($receipt && $op !== 'codes') {
                    Guard::require($receipt['until'] > now()->timestamp, 409);
                }
            }
            $check();

            return $result;
        }, 1);
        Guard::require($result !== null, 403);
        if ($marker) {
            $r->session()->forget(PreVisitContextService::MARKER);
            $r->session()->put(Binding::MARKER, $marker);
        } elseif (($result['released'] ?? false) && $r->session()->get(Binding::MARKER.'.context') === $result['context_id']) {
            $r->session()->forget(Binding::MARKER);
        }

        return $result;
    }

    /** Actions describe the locked workflow state. Each POST authorizes again. */
    private function view(Request $request, Usage $g, array $marker): array
    {
        $result = ['bound' => true, 'context_id' => $marker['context'], 'identity_consent_id' => $g->proof->consent->id,
            'visit_id' => $g->visit?->id, 'status' => $g->visit?->status, 'consent_id' => $g->decision?->id];
        $release = ! DB::table('assistance_requests')->where('kiosk_session_id', $marker['context'])->exists();
        $actions = ['WITHDRAW_IDENTITY'];
        if (! $g->visit) {
            if ($g->admissionOpen()) {
                $actions[] = 'ACCEPT_SCREENING';
            }
            if ($release) {
                $actions[] = 'DECLINE_SCREENING';
                $actions[] = 'ABANDON';
            }
            $result += ['decision_ref' => $marker['interaction'], 'policy_version' => self::POLICY, 'notice' => self::NOTICE];
        } else {
            if ($release) {
                $actions[] = 'WITHDRAW_SCREENING';
                $actions[] = 'CANCEL_VISIT';
            }
            $actions[] = 'APPEND_SYMPTOMS';
            if ($g->visit->status === 'IN_PROGRESS') {
                $result['plan'] = VisitCare::operationalPlan($g);
            } elseif ($g->admissionOpen() && ! $g->visit->started_at && ! $g->visit->screening_plan) {
                if (! SessionSecurity::historyConfirmed($request, $request->user('web'))) {
                    $actions[] = 'REAUTHENTICATE_HISTORY';
                } else {
                    $this->health->history($request);
                    $profile = VisitCare::latest($g);
                    $plan = VisitCare::plan($g->patient->birth_date, $profile);
                    $this->health->history($request);
                    if ($g->admissionOpen()) {
                        if (! $profile && ! $g->visit->patient_health_profile_id) {
                            $actions[] = 'SUBMIT_INITIAL_PROFILE';
                        } elseif ($profile && ! $plan['staff_required']) {
                            $actions[] = 'START_VISIT';
                        }
                    }
                }
            }
        }

        return $result + ['allowed_actions' => $actions];
    }

    private function decide(Usage $g, int $actor, array $marker, array $data): array
    {
        Guard::require(! $g->visit && ! $g->decision, 409);
        Guard::require(hash_equals($marker['interaction'], $data['decision_ref']) && $data['policy_version'] === self::POLICY, 403);
        $context = $g->session->id;
        $stamp = Time::stamp(now()->timestamp);
        $id = (string) Str::uuid();
        $accepted = $data['accepted'];
        DB::table('consents')->insert(['id' => $id, 'actor_user_id' => $actor, 'consenter_user_id' => $actor, 'consenter_capacity' => 'SELF',
            'kiosk_session_id' => $context, 'patient_profile_id' => $g->patient->id, 'purpose' => 'SCREENING', 'policy_version' => self::POLICY,
            'accepted' => $accepted, 'decided_at' => $stamp, 'created_at' => $stamp, 'updated_at' => $stamp]);
        ScreeningAudit::record($actor, $context, $accepted ? 'SCREENING_ACCEPTED' : 'SCREENING_DECLINED', $id);
        if (! $accepted) {
            $g->release($actor);
            Binding::forget($context);

            return ['context_id' => $context, 'released' => true, 'accepted' => false, 'consent_id' => $id];
        }
        $vid = (string) Str::uuid();
        $profile = VisitCare::latest($g);
        DB::table('visits')->insert(['id' => $vid, 'status' => 'PENDING', 'patient_profile_id' => $g->patient->id, 'patient_health_profile_id' => $profile?->id,
            'kiosk_id' => $g->session->kiosk_id, 'created_at' => $stamp, 'updated_at' => $stamp]);
        Guard::require(DB::table('consents')->where('id', $id)->whereNull('visit_id')->update(['visit_id' => $vid]) === 1, 409);
        Guard::require(DB::table('kiosk_sessions')->where('id', $context)->whereNull('visit_id')->whereNull('closed_at')
            ->update(['visit_id' => $vid, 'updated_at' => $stamp]) === 1, 409);
        ScreeningAudit::record($actor, $context, 'VISIT_PENDING', $vid);
        $result = ['accepted' => true, 'visit_id' => $vid, 'consent_id' => $id, 'status' => 'PENDING'];
        if (isset($data['answers'])) {
            $result += VisitCare::symptoms($vid, $context, $actor, $data['answers'], 0);
            \App\Services\EWS\Assessments::refresh($g->accepted($vid, $id));
        }

        return $result;
    }

    private function append(Usage $g, int $actor, array $data): array
    {
        Guard::require($g->decision && in_array($g->visit?->status,['PENDING', 'IN_PROGRESS'],true),409);

        return VisitCare::symptoms($g->visit->id,$g->session->id,$actor,$data['answers'],$data['expected_revision']);
    }
}
