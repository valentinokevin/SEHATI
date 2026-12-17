<?php

declare(strict_types=1);

use Database\Seeders\SeedSafety;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

$root = dirname(__DIR__, 2);
if (PHP_SAPI !== 'cli-server' || getenv('APP_ENV') !== 'testing' || !str_starts_with(basename($root), 'sehati-f42-browser-')
    || fileperms($root) & 0077 || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    http_response_code(403);
    exit;
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
SeedSafety::testing();

if (preg_match('~^/build/assets/[A-Za-z0-9._-]+\.(css|js)$~D', $_SERVER['REQUEST_URI'])
    || in_array($_SERVER['REQUEST_URI'], ['/images/kader/logo-sehati.png', '/audio/panduan-persiapan.mp3'], true)) {
    return false;
}

$clockFile = $root.'/browser-clock';
$offset = is_file($clockFile) ? (int) file_get_contents($clockFile) : 0;
Carbon::setTestNow(Carbon::parse('2026-12-14T08:30:00+07:00')->addSeconds($offset));
config(['session.driver'=>'database', 'session.connection'=>null, 'session.table'=>'sessions', 'session.lottery'=>[0,100],
    'cache.default'=>'database', 'cache.limiter'=>'array',
    'cache.stores.database.connection'=>'pgsql', 'cache.stores.database.table'=>'cache']);
$app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery {
    protected function runningUnitTests() { return false; }
});
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root.'/public/index.php';
$request = Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
