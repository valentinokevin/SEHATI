<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Enums\Role;
use App\Models\Device;
use App\Http\Middleware\IdentitySerializedStartSession as Session;
use App\Models\User;
use App\Services\Identity\IdentityPersistedSession;
use App\Services\Kiosk\Operations;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Binding, Usage};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Workflow
{
    public function run(Request $request, string $operation, array $input): array
    {
        $actor = $request->user('web');
        Guard::require($actor instanceof User && $request->hasSession(), 401);
        Guard::require(in_array($actor->role, [Role::WARGA, Role::KADER], true), 403);
        $session = $request->session()->getId();
        Guard::require($request->attributes->get(Session::ATTRIBUTE) === $session, 401);
        Session::assertHeld($session);
        $persisted = new IdentityPersistedSession();
        $persisted->assertCurrent($request, $actor);
        $resource = $request->attributes->get('sehati.authorized_resource');
        $visit = $request->route('visit');
        if ($operation === 'open' || $operation === 'manual') {
            $receipt = null;
            $context = Ingestion::context($visit);
            if ($actor->role === Role::WARGA) {
                $receipt = Binding::lock($context);
            }
            $device = $operation === 'open' ? Device::query()->whereKey($input['device_id'])->lockForUpdate()->first() : null;
            $graph = Usage::measurement($context, $visit, $actor->id);
            Guard::require(DB::table('users')->where('id', $actor->id)->value('role') === $actor->role->value, 403);
            if ($actor->role === Role::WARGA) {
                Guard::require($operation === 'open' && $graph->patient->user_id === $actor->id, 403);
                Binding::current($request, $graph, $receipt);
            } else {
                Operations::assigned($graph->session->kiosk_id, $actor->id);
            }
            if ($operation === 'open') {
                Guard::require($device && $device->kiosk_id === $graph->session->kiosk_id && $device->simulated
                    && $device->is_authorized && $device->status->value === 'READY', 403);
                $result = Attempts::open($graph, $device, $input['group'], $input['request_id'], $actor->id);
            } else {
                $result = Manual::record($graph, $actor->id, $input);
            }
        } else {
            $receipt = null;
            if ($operation === 'request' && $actor->role === Role::WARGA) {
                $locator = Ingestion::context($visit);
                $receipt = Binding::lock($locator);
            }
            $kiosk = $visit ? $resource->kiosk_id : $resource->id;
            Guard::require(DB::table('kiosks')->where('id', $kiosk)->lockForUpdate()->first() !== null, 403);
            Guard::require(DB::table('users')->where('id', $actor->id)->lock('for no key update')->value('role') === $actor->role->value, 403);
            if ($actor->role === Role::KADER) {
                Operations::assigned($kiosk, $actor->id);
            }
            if ($operation === 'request') {
                $context = DB::table('kiosk_sessions')->where('visit_id', $visit)->where('kiosk_id', $kiosk)
                    ->where('kind', 'SCREENING')->whereNull('closed_at')->lockForUpdate()->first();
                $v = DB::table('visits')->where('id', $visit)->where('kiosk_id', $kiosk)->lockForUpdate()->first();
                Guard::require($context && $v && $context->patient_profile_id === $v->patient_profile_id
                    && in_array($v->status, ['PENDING','IN_PROGRESS'], true), 403);
                if ($actor->role === Role::WARGA) {
                    Guard::require(DB::table('patient_profiles')->where('id', $v->patient_profile_id)->sharedLock()
                        ->value('user_id') === $actor->id, 403);
                    Binding::assistance($request, $context, $receipt);

                }
                $result = ($input['action'] ?? null) === 'STATUS'
                    ? Assistance::status($v->id, $context->id, $input['request_id'] ?? null)
                    : Assistance::create($input['request_id'], $v, $context->id, $actor->id, 'REQUEST_KADER');
            } elseif ($operation === 'transition') {
                Guard::require($actor->role === Role::KADER, 403);
                $result = Assistance::transition($kiosk, $input['request_id'], $actor->id, $input['action']);
            } else {
                Guard::require($actor->role === Role::KADER, 403);
                $result = ['requests' => DB::table('assistance_requests')->where('kiosk_id', $kiosk)
                    ->whereIn('status', ['REQUESTED','ACKNOWLEDGED'])->orderBy('requested_at')->orderBy('id')->limit(100)
                    ->get()->map(Assistance::view(...))->all()];
            }
        }
        $persisted->assertCurrent($request, $actor);
        Session::assertHeld($session);
        return $result;
    }
}
