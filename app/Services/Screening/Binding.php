<?php

declare(strict_types=1);

namespace App\Services\Screening;

use App\Services\Identity\IdentityRules as Time;
use App\Services\Identity\PreVisitContextService;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Encrypted one-use challenge or current browser digest. No medical input. */
final class Binding
{
    public const PREFIX = 'sehati:screening:v1:';

    public const MARKER = 'sehati.screening.v1';

    public static function lock(string $id, bool $replace = false): ?array
    {
        // Serialize absent receipt creation too. Always before kiosk acquisition.
        DB::selectOne("select pg_advisory_xact_lock(hashtext('sehati.screening.v1'),hashtext(?))", [$id]);
        $row = DB::table('cache')->where('key', self::PREFIX.$id)->lockForUpdate()->first();
        if ($replace || ! $row || $row->expiration <= now()->timestamp) {
            return null;
        }
        $data = json_decode(Crypt::decryptString($row->value), true, 8, JSON_THROW_ON_ERROR);
        Guard::require($data['context'] === $id && $data['until'] === $row->expiration, 503);

        return $data;
    }

    private static function save(array $data): void
    {
        DB::table('cache')->upsert([['key' => self::PREFIX.$data['context'], 'expiration' => $data['until'],
            'value' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR))]], ['key'], ['expiration', 'value']);
    }

    public static function forget(string $id): void
    {
        DB::table('cache')->where('key', self::PREFIX.$id)->delete();
    }

    private static function scope(Usage $g, string $id): array
    {
        return ['context' => $id, 'user' => $g->patient->user_id, 'patient' => $g->patient->id, 'issuer' => $g->source->opened_by_user_id,
            'kiosk' => $g->session->kiosk_id, 'source' => $g->source->id, 'identity' => $g->proof->consent->id, 'policy' => Routine::POLICY];
    }

    public static function issue(Usage $g, int $actor): array
    {
        $id = $g->session->id;
        $code = bin2hex(random_bytes(16));
        $until = now()->timestamp + 300;
        self::save(self::scope($g, $id) + ['hash' => hash('sha256', $code), 'attempts' => 0, 'until' => $until]);
        ScreeningAudit::record($actor, $id, 'BINDING_ISSUED', $id);

        return ['context_id' => $id, 'binding_code' => $code, 'expires_at' => Time::stamp($until)];
    }

    public static function authorize(Request $request, Usage $g, ?array $receipt, ?string $code, PreVisitContextService $identity): bool
    {
        $id = $g->session->id;
        if ($code === null) {
            Guard::require(! $g->transferred() && ! $g->proof->enrolled && ! $receipt && ! DB::table('audit_logs')->where('correlation_id', $id)
                ->where('action', 'BINDING_ISSUED')->exists(), 403);
            $m = $identity->marker($request, $id);
            Guard::require($m['mode'] === 'WARGA_SELF' && $m['participant_id'] === $g->patient->user_id
                && $m['issuer_id'] === $g->source->opened_by_user_id && $m['consent_id'] === $g->proof->consent->id
                && $m['issued_at'] === Time::epoch($g->source->opened_at), 403);

            return true;
        }
        Guard::require(isset($receipt['hash']) && $receipt['until'] > now()->timestamp && $receipt['until'] <= now()->timestamp + 300
            && $receipt['attempts'] < 3 && array_intersect_key($receipt, self::scope($g, $id)) === self::scope($g, $id), 403);
        if (! hash_equals($receipt['hash'], hash('sha256', $code))) {
            if (++$receipt['attempts'] >= 3) {
                self::forget($id);
            } else {
                self::save($receipt);
            }

            // Return a denial, so the transaction can commit this failed attempt.
            return false;
        }

        return true;
    }

    public static function bind(Request $r, Usage $g, int $actor): array
    {
        $id = $g->session->id;
        if (! $g->transferred()) {
            $stamp = $g->release($actor, 'SELF_SCREENING_TRANSFER');
            self::forget($id);
            $id = (string) Str::uuid();
            DB::table('kiosk_sessions')->insert(['id' => $id, 'kiosk_id' => $g->session->kiosk_id, 'kind' => 'SCREENING', 'opened_by_user_id' => $actor,
                'patient_profile_id' => $g->patient->id, 'opened_at' => $stamp, 'created_at' => $stamp, 'updated_at' => $stamp]);
            ScreeningAudit::record($actor, $id, 'SCREENING_TRANSFERRED', $g->source->id);
        }
        $marker = self::scope($g, $id) + ['session' => hash('sha256', $r->session()->getId()), 'interaction' => (string) Str::uuid()];
        self::save($marker + ['until' => now()->timestamp + 900]);
        ScreeningAudit::record($actor, $id, 'SCREENING_BOUND', $id);

        return $marker;
    }

    /** Assistance checks the screening receipt independently of routine consent. */
    public static function assistance(Request $request, object $context, ?array $receipt): void
    {
        $marker = $request->session()->get(self::MARKER);
        Guard::require(is_array($marker) && isset($receipt['interaction']) && $receipt['until'] > now()->timestamp
            && $marker['session'] === hash('sha256', $request->session()->getId())
            && $marker['context'] === $context->id && $marker['patient'] === $context->patient_profile_id
            && $marker['kiosk'] === $context->kiosk_id && $marker['user'] === $request->user('web')->id
            && ($marker + ['until' => $receipt['until']]) === $receipt, 403);
    }

    public static function current(Request $r, Usage $g, ?array $receipt): array
    {
        $m = $r->session()->get(self::MARKER);
        $scope = self::scope($g, $g->session->id);
        Guard::require(is_array($m) && isset($receipt['interaction']) && $receipt['until'] > now()->timestamp
            && $m['session'] === hash('sha256', $r->session()->getId()) && array_intersect_key($m,$scope) === $scope
            && ($m + ['until' => $receipt['until']]) === $receipt, 403);

        return $m;
    }
}
