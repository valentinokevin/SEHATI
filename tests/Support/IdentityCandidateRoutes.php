<?php

declare(strict_types=1);
namespace Tests\Support;
use App\Http\Controllers\Api\V1\IdentityApiController;
use App\Http\Middleware\IdentitySerializedStartSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
/** Assert real application wiring; never register or override application routes. */
final class IdentityCandidateRoutes
{
    public static function register(): void
    {
        if (!app()->environment('testing') || !app(StartSession::class) instanceof IdentitySerializedStartSession) throw new \LogicException('Actual session binding missing.');
        foreach (['contexts.store'=>'reserve','contexts.cancel'=>'cancel','consents.store'=>'consent','consents.revoke'=>'revoke','verifications.store'=>'verify'] as $name=>$method) {
            $r=Route::getRoutes()->getByName('api.v1.identity.'.$name);
            if (!$r || $r->getActionName()!==IdentityApiController::class.'@'.$method || $r->methods()!==['POST']) throw new \LogicException('Actual identity route missing.');
        }
    }
}
