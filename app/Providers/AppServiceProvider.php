<?php

declare(strict_types=1);

namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Visit;
use App\Policies\VisitPolicy;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void { Gate::policy(Visit::class, VisitPolicy::class); }
}
