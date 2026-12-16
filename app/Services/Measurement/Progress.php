<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Enums\Role;
use App\Http\Middleware\IdentitySerializedStartSession as Session;
use App\Services\Identity\IdentityPersistedSession;
use App\Services\Kiosk\Operations;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Binding, Usage, VisitCare};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Progress
{
    public function read(Request $request, bool $details): array
    {
        $actor = $request->user('web');
        $sid = $request->session()->getId();
        Guard::require($request->attributes->get(Session::ATTRIBUTE) === $sid, 401);
        Session::assertHeld($sid);
        $session = new IdentityPersistedSession();
        $session->assertCurrent($request, $actor);
        $visit = $request->attributes->get('sehati.authorized_resource')->id;
        $id = Ingestion::context($visit);
        $receipt = $actor->role === Role::WARGA ? Binding::lock($id) : null;
        $g = Usage::measurement($id, $visit, $actor->id);
        Guard::require(DB::table('users')->where('id', $actor->id)->value('role') === $actor->role->value, 403);
        if ($actor->role === Role::WARGA) {
            Guard::require($actor->id === $g->patient->user_id, 403);
            Binding::current($request, $g, $receipt);
        } elseif ($actor->role === Role::KADER) {
            Operations::assigned($g->session->kiosk_id, $actor->id);
            $details = false;
        } else {
            Guard::require($details && $actor->role === Role::DOKTER && $g->visit->doctor_user_id === $actor->id
                && DB::table('doctor_profiles')->where('user_id', $actor->id)->sharedLock()->value('is_active') === true, 403);
        }
        $plan = VisitCare::operationalPlan($g);
        $rows = DB::table('measurements')->where('visit_id', $visit)->orderBy('parameter')
            ->get(['visit_id','device_id','parameter','value','unit','quality','acquisition_id','measured_at','source','method']);
        $session->assertCurrent($request, $actor);
        Session::assertHeld($sid);

        return self::summarize($visit, $plan, $rows, $details);
    }

    public static function summarize(string $visit, array $plan, iterable $rows, bool $details): array
    {
        $out = $plan + ['valid' => [], 'missing' => [], 'retry_required' => [], 'unavailable' => [], 'incomplete_acquisitions' => []];
        $byCode = $values = $records = [];
        $codes = [...$plan['required'], ...$plan['optional']];
        foreach ($rows as $row) {
            $spec = Catalog::PARAMETERS[$row->parameter] ?? null;
            Guard::require($spec && $row->visit_id === $visit && $row->unit === $spec[1]
                && in_array($spec[2], $codes, true) && !isset($byCode[$spec[2]]), 409);
            $byCode[$spec[2]] = $row;
            if ($details) {
                $records[] = ['parameter' => $spec[2], 'quality' => $row->quality, 'unit' => $row->unit,
                    'value' => $row->quality === 'VALID' ? $row->value : null, 'measured_at' => gmdate('c', strtotime($row->measured_at)),
                    'simulated' => $row->source === 'SIMULATED'];
            }
        }
        foreach ($codes as $code) {
            $row = $byCode[$code] ?? null;
            $out[$row ? strtolower($row->quality) : 'missing'][] = $code;
            if ($row?->quality === 'VALID') {
                $values[$code] = $row->value;
            }
        }
        $blocked = array_diff($plan['required'], $out['valid']);
        foreach (Catalog::PAIRS as $family => [$first, $second]) {
            $a = $byCode[Catalog::PARAMETERS[$first][2]] ?? null;
            $b = $byCode[Catalog::PARAMETERS[$second][2]] ?? null;
            if (!$a && !$b) {
                continue;
            }
            if (!$a || !$b || !$a->acquisition_id || $a->acquisition_id !== $b->acquisition_id
                || $a->device_id !== $b->device_id || $a->source !== $b->source || $a->method !== $b->method
                || strtotime($a->measured_at) !== strtotime($b->measured_at) || $a->quality !== 'VALID' || $b->quality !== 'VALID') {
                $out['incomplete_acquisitions'][] = $family;
                if (array_intersect($plan['required'], [Catalog::PARAMETERS[$first][2], Catalog::PARAMETERS[$second][2]])) {
                    $blocked[] = $family;
                }
            }
        }
        $out['measurement_complete'] = !$blocked;
        if ($details) {
            $out['measurements'] = $records;
            $out['bmi_kg_m2'] = ($values['WEIGHT'] ?? 0) > 0 && ($values['HEIGHT'] ?? 0) > 0
                ? number_format($values['WEIGHT'] / (($values['HEIGHT'] / 100) ** 2), 2, '.', '') : null;
        }

        return $out;
    }
}
