<?php

declare(strict_types=1);

use App\Services\Identity\GuardianVerificationService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\Support\PatientScenario;

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing') {
    exit(1);
}

try {
    $in = json_decode(stream_get_contents(STDIN, 32768), true, 12, JSON_THROW_ON_ERROR);
    $dir = $in['dir'];
    if (! is_dir($dir) || is_link($dir) || realpath(dirname($dir)) !== realpath(sys_get_temp_dir())
        || ! preg_match('/^sehati-f23-[a-f0-9]{32}$/D', basename($dir))) {
        exit(1);
    }
    $root = dirname(__DIR__, 2);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();
    Carbon::setTestNow(Carbon::createFromTimestampUTC($in['at']));
    PatientScenario::durable();
    $app['session']->forgetDrivers();
    $app->forgetInstance('session.store');
    Auth::forgetGuards();
    $app->forgetInstance('auth.driver');
    $phase = $in['phase'];
    $pause = static function (string $sql) use ($phase, $dir) {
        static $done = false;
        $match = match ($phase) {
            'locator' => str_starts_with($sql, 'select "g"."id",'),
            'parent' => str_contains($sql, 'from "patient_profiles"') && str_contains($sql, 'for no key update'),
            'before','after' => str_contains($sql, 'from "sessions"') && str_contains($sql, 'for update'),
        };
        if ($done || ! $match) {
            return;
        }
        $done = true;
        if (! touch($dir.'/entered')) {
            throw new RuntimeException;
        }
        $deadline = hrtime(true) + 12_000_000_000;
        while (! is_file($dir.'/release')) {
            if (hrtime(true) > $deadline) {
                throw new RuntimeException;
            }
            usleep(10000);
        }
    };
    if ($phase === 'before') {
        DB::connection()->beforeExecuting($pause);
    } else {
        DB::listen(fn ($event) => $pause($event->sql));
    }
    $read = $phase === 'locator';
    $uri = $read ? '/api/v1/patients/'.GuardianVerificationService::CHILD_ID.'/health-profile' : '/__test_patient_command';
    $request = Request::create($uri, $read ? 'GET' : 'POST', [], [config('session.cookie') => $in['cookie']], [],
        ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $in['csrf']],
        $read ? '' : json_encode($in['body'], JSON_THROW_ON_ERROR));
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    echo $response->getStatusCode();
} catch (Throwable) {
    exit(1);
}
