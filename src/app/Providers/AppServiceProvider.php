<?php

namespace App\Providers;

use App\Services\WorkingDays\HolidayProvider;
use App\Services\WorkingDays\NagerDateHolidayProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HolidayProvider::class, NagerDateHolidayProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Behind the root .htaccess rewrite, the request path is /src/public/...; generate clean URLs.
        if (! $this->app->environment('local') && ! $this->app->runningInConsole()) {
            URL::forceRootUrl(config('app.url'));
        }
    }
}
