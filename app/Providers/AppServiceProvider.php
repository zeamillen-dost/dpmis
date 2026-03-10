<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Gate;   // ⬅️ add this
use Illuminate\Support\Facades\URL;

// ⬇️ add these:
use Laravel\Passport\Passport;
use Carbon\CarbonInterval;



class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
            $this->app->singleton(Client::class, function () {
            return new Client([
                'http_errors' => true, // throw on 4xx/5xx
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */

    public function boot(): void
    {
        // 🔴 ADD THIS FIRST
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        config([
            'passport.password.enabled'  => true,
            'passport.password.provider' => 'users',
        ]);

        Vite::prefetch(concurrency: 3);

        Inertia::share([
            'auth' => fn () => [
                'user' => Auth::user(),
                'can'  => fn () => [
                    'editAgenda' => Auth::check() ? Gate::allows('edit-agenda') : false,
                ],
            ],
        ]);

        Passport::tokensCan([
            'dpmis:read'  => 'Read DPMIS resources',
            'dpmis:write' => 'Write DPMIS resources',
        ]);

        Passport::tokensExpireIn(CarbonInterval::hours(2));
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
    }
}
