<?php

namespace App\Providers;

use App\Models\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        // Force HTTPS URLs in production (Render uses reverse proxy)
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Menu navigasi "Event" hanya muncul saat ada event yang sedang berlangsung
        View::composer('layouts.app', function ($view) {
            $view->with('navEvent', Event::ongoing()->latest('starts_at')->first());
        });
    }
}
