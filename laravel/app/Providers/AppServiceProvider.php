<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        // 農場アプリの管理者判定。HealthApp の User には isAdmin がないので、ある場合だけ使う。
        Gate::define('admin', fn ($user) => method_exists($user, 'isAdmin') && $user->isAdmin());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
