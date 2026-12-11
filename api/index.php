<?php

declare(strict_types=1);

define('LARAVEL_START', microtime(true));

$basePath = dirname(__DIR__);
$storagePath = sys_get_temp_dir() . '/sehati-laravel';

$directories = [
    $storagePath,
    $storagePath . '/app',
    $storagePath . '/app/private',
    $storagePath . '/app/public',
    $storagePath . '/framework',
    $storagePath . '/framework/cache',
    $storagePath . '/framework/cache/data',
    $storagePath . '/framework/sessions',
    $storagePath . '/framework/views',
    $storagePath . '/logs',
    $storagePath . '/bootstrap/cache',
];

foreach ($directories as $directory) {
    if (
        !is_dir($directory)
        && !mkdir($directory, 0700, true)
        && !is_dir($directory)
    ) {
        throw new RuntimeException(
            'Unable to initialize temporary storage.'
        );
    }
}

$runtimePaths = [
    'APP_PACKAGES_CACHE' =>
        $storagePath . '/bootstrap/cache/packages.php',
    'APP_SERVICES_CACHE' =>
        $storagePath . '/bootstrap/cache/services.php',
    'VIEW_COMPILED_PATH' =>
        $storagePath . '/framework/views',
];

foreach ($runtimePaths as $name => $value) {
    putenv($name . '=' . $value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require $basePath . '/vendor/autoload.php';

$app = require $basePath . '/bootstrap/app.php';

$app->useStoragePath($storagePath);

$app->booted(function (): void {
    Illuminate\Support\Facades\URL::forceScheme('https');
});


/*
|--------------------------------------------------------------------------
| Normalize Vercel Front Controller
|--------------------------------------------------------------------------
| Prevent the /api function directory from being interpreted
| as the application's URL base path.
*/

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

$request = Illuminate\Http\Request::capture();

$app->handleRequest($request);

