<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Confirmation;
use App\Observers\ConfirmationObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Confirmation::observe(ConfirmationObserver::class);
    }
}
