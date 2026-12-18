<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
Artisan::command('sehati:check', function () { $this->info('SEHATI: '.PHP_VERSION.' / '.app()->version()); $this->line('pdo_pgsql: '.(extension_loaded('pdo_pgsql')?'yes':'no')); })->purpose('Check local runtime; no database mutation');

\Illuminate\Support\Facades\Schedule::command('sehati:measurement-timeouts')->everyTenSeconds()->withoutOverlapping();

Artisan::command('sehati:purge-synthetic-visit {visit} {--final-demo=} {--execute}', function () {
    try {
        $executed = app(\App\Services\MedicalHistory\Retention::class)->purge(
            $this->argument('visit'), (string) $this->option('final-demo'), (bool) $this->option('execute'),
        );
    } catch (\Illuminate\Database\QueryException) {
        $this->error('Purge refused by database integrity checks. No changes were committed.');
        return 1;
    } catch (\RuntimeException $error) {
        $this->error($error->getMessage());
        return 1;
    }
    $this->info($executed ? 'Synthetic Visit purged and audited.' : 'Eligible Visit. Preview left records unchanged.');
    return 0;
})->purpose('Preview or explicitly purge one expired synthetic Visit in a guarded database');
