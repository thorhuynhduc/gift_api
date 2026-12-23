<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            foreach (glob(app_path('Modules') . '/*/routes.php') as $filename) {
                Route::middleware('api')
                    ->prefix('api/v1')
                    ->group($filename);
            }
        });

    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(1000)->by($request->ip());
        });

        // Sau reverse proxy thì $request->ip() là IP của proxy, dùng nó là cả website
        // chung một hạn mức. Host Nginx ghi đè X-Real-IP bằng IP thật của khách.
        RateLimiter::for('contact', function (Request $request) {
            $ip = $request->header('X-Real-IP') ?: $request->ip();

            return [
                Limit::perMinute(5)->by('m:'.$ip),
                Limit::perHour(20)->by('h:'.$ip),
            ];
        });
    }
}
