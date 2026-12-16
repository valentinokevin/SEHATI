<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use Database\Seeders\SeedSafety;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

// Private router for the short-lived Artisan child. Never serve static files.
if (PHP_SAPI !== 'cli-server' || getenv('APP_ENV') !== 'testing' || !getenv('SEHATI_RUN')
    || $_SERVER['REMOTE_ADDR'] !== '127.0.0.1') {
    http_response_code(403);
    exit;
}
try {
    $root = dirname(__DIR__, 3);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();
    SeedSafety::testing();
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $_SERVER['REQUEST_URI'] === '/__ready') {
        echo hash('sha256', getenv('SEHATI_RUN'));
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SERVER['REQUEST_URI'] !== '/api/v1/iot/measurements'
        || !hash_equals(getenv('SEHATI_RUN'), $_SERVER['HTTP_X_SEHATI_RUN'] ?? '')) {
        http_response_code(403);
        exit;
    }
    config(['cache.default' => 'database', 'cache.stores.database.connection' => 'pgsql', 'cache.stores.database.table' => 'cache']);
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $root.'/public/index.php';
    $request = Request::capture();
    $response = $kernel->handle($request);
    $response->send();
    $kernel->terminate($request, $response);
} catch (\Throwable) {
    http_response_code(503);
}
