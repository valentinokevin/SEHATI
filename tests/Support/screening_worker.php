<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\PatientScenario;

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing') {
    exit(1);
}
try {
    $in = json_decode(stream_get_contents(STDIN, 32768), true, 10, JSON_THROW_ON_ERROR);
    $root = dirname(__DIR__, 2);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();
    Carbon::setTestNow(Carbon::createFromTimestampUTC($in['at']));
    PatientScenario::durable();
    if (isset($in['review_database'])) {
        $dir = $in['review_database'];
        if (!is_string($dir) || is_link($dir) || realpath(dirname($dir)) !== realpath(sys_get_temp_dir())
            || !preg_match('/^sehati-measurement-review-[a-f0-9]{32}$/D', basename($dir))) {
            exit(1);
        }
        $app->useDatabasePath($dir);
    }
    $app['session']->forgetDrivers();
    $app->forgetInstance('session.store');
    $db = DB::connection();
    $pid = $db->selectOne('select pg_backend_pid() as pid')->pid;
    fwrite(STDOUT, $pid."\n");
    if ($in['uri'] === '/api/v1/__test_measurement_timeouts') {
        echo \Illuminate\Support\Facades\Artisan::call('sehati:measurement-timeouts');
        exit;
    }
    if ($in['advance']) {
        DB::listen(function ($q) use ($in) {
            if (str_contains($q->sql, 'from "kiosks"') && str_contains($q->sql, 'for update')) {
                Carbon::setTestNow(Carbon::createFromTimestampUTC($in['at'] + $in['advance']));
            }
        });
    }
    $headers = ['REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json'];
    $cookies = [];
    if (isset($in['bearer'])) {
        $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$in['bearer'];
    } else {
        $cookies[config('session.cookie')] = $in['cookie'];
        $headers['HTTP_X_CSRF_TOKEN'] = $in['csrf'];
    }
    $request = Request::create($in['uri'], $in['body'] === null ? 'GET' : 'POST', [], $cookies, [], $headers, json_encode($in['body'], JSON_THROW_ON_ERROR));
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    echo $response->getStatusCode();
} catch (Throwable) {
    exit(1);
}
