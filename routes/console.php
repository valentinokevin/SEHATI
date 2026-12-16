<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
Artisan::command('sehati:check', function () { $this->info('SEHATI: '.PHP_VERSION.' / '.app()->version()); $this->line('pdo_pgsql: '.(extension_loaded('pdo_pgsql')?'yes':'no')); })->purpose('Check local runtime; no database mutation');

\Illuminate\Support\Facades\Schedule::command('sehati:measurement-timeouts')->everyTenSeconds()->withoutOverlapping();
