<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Gate;   // ⬅️ add this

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


  	  config([
        'passport.password.enabled'  => true,
        'passport.password.provider' => 'users',
    ]);
        Vite::prefetch(concurrency: 3);
        Inertia::share([
            'auth' => fn () => [
                'user' => Auth::user(),
            'can'  => fn () => [
            // will be true only if the signed-in user passes the Gate
            'editAgenda' => Auth::check() ? Gate::allows('edit-agenda') : false,
        ],
            ],
        ]);



        
        // ✅ Define scopes shown / enforced by Passport
        Passport::tokensCan([
            'dpmis:read'  => 'Read DPMIS resources',
            'dpmis:write' => 'Write DPMIS resources',
        ]); // docs: Token Scopes → Defining Scopes. :contentReference[oaicite:1]{index=1}

        // (Optional) Shorten token lifetimes
        Passport::tokensExpireIn(CarbonInterval::hours(2));
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        // docs: Configuration → Token Lifetimes. :contentReference[oaicite:2]{index=2}
    }
}
