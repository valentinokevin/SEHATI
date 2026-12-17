<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Services\Auth\ResourceScope;
use Illuminate\Http\Request;

final class ConsultationController extends ScreenController
{
    public function show(Request $request)
    {
        if ($request->user()->role !== Role::WARGA || $request->query->has('appointment')) {
            return parent::show($request);
        }
        $screen = config('screens')[$request->route()->getName()];
        $appointments = app(ResourceScope::class)->appointments($request->user())
            ->whereIn('status', ['BOOKED','IN_PROGRESS'])
            ->where('end_at', '>', now()->toIso8601String())->orderBy('start_at')->limit(20)->get(['id','start_at','end_at']);

        return response()->view($screen['view'], compact('screen', 'appointments'), 200, ['Cache-Control' => 'no-store, private']);
    }
}
