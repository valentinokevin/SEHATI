<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Application-local defense in depth: never capture raw exception arguments.
// Do not modify global PHP configuration or disable exception reporting.
if (!(bool) ini_get('zend.exception_ignore_args')) {
    ini_set('zend.exception_ignore_args', '1');
}

if (!(bool) ini_get('zend.exception_ignore_args')) {
    throw new \RuntimeException(
        'Required exception argument protection unavailable.'
    );
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        // Check F2.3 body limits before the framework's JSON normalization.
        $middleware->prepend(App\Http\Middleware\PatientIpThrottle::class);
        $middleware->prepend(App\Http\Middleware\ScreeningThrottle::class);
        $middleware->append(App\Http\Middleware\IdentityIpThrottle::class);
        $middleware->alias([
            'role' => App\Http\Middleware\RequireRole::class,
            'history.reauth' => App\Http\Middleware\RequireHistoryReauthentication::class,
        ]);
        $middleware->web(append: [App\Http\Middleware\EnforceHumanSession::class]);
        $middleware->trimStrings(except: ['nik','password']);
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) => route(\App\Services\Auth\PortalLogin::forGuest($request)));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['nik','password','password_confirmation','current_password','pairing_code','pairing_id']);
        // The same-origin human JSON API and bearer-only technical API never
        // fall back to HTML error pages or login redirects on exceptions.
        $exceptions->shouldRenderJsonWhen(fn (\Illuminate\Http\Request $request) =>
            $request->is('api/v1/*') || $request->expectsJson());
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            // Redact exception-generated JSON server errors, including an
            // accidentally supplied HTTP exception message. Preserve status/headers.
            if ($response instanceof \Symfony\Component\HttpFoundation\JsonResponse && $response->getStatusCode() >= 500) {
                $response->setData(['message' => 'Terjadi kesalahan pada server.']);
            }
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
            return $response;
        });
    })
    ->create();
