<?php

namespace App\Providers;

use App\Services\Clients\ClientFactory;
use App\Services\Dashboard;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ClientFactory::class);
        $this->app->singleton(Dashboard::class);
    }

    public function boot(): void
    {
        Blade::anonymousComponentPath(resource_path('views/components'));

        View::composer(['layouts.app', 'instances.index'], function ($view) {
            $view->with('statuses', app(Dashboard::class)->status());
        });
    }
}
