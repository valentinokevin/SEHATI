<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

abstract class ScopedVisitController extends ScreenController
{
    public function show(Request $request)
    {
        $visit = $request->query('visit');
        if ($visit !== null) {
            abort_unless(is_string($visit) && Str::isUuid($visit), 403);
            $row = Visit::query()->withScreeningConsent()->find($visit);
            abort_unless($row && Gate::forUser($request->user())->allows('readReview',$row),403);
        }
        return parent::show($request);
    }
}
