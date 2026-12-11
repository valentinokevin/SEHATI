<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class ScreenController extends Controller {
    public function show(Request $request) {
        // config keys are literal route names; Laravel dot lookup is not suitable here.
        $screen = config('screens')[$request->route()->getName()] ?? null;
        abort_unless($screen, 404);
        return response()->view($screen['view'], ['screen'=>$screen], 200, ['Cache-Control'=>'no-store, private']);
    }
}
