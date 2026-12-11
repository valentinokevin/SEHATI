<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
class PendingController extends Controller {
    public function __invoke() { return response()->json(['message'=>'Modul belum diimplementasikan.','implemented'=>false,'simulated'=>true], 501); }
}
