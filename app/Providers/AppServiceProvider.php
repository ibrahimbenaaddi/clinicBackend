<?php

namespace App\Providers;

use App\Traits\LogError;
use Exception;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    use LogError;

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
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip())->response(function (Request $request, array $headers) {
                self::theLog('rateLimiter', 'AppServiceProvider', new Exception('This Ip try to brute-force the App :' . $request->ip()));
                return response()->json(['message' => '429 Too Many Requests'], 429, $headers);
            });
        });

        RateLimiter::for('app', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip())->response(function (Request $request, array $headers) {
                self::theLog('rateLimiter', 'AppServiceProvider', new Exception('This Ip try to brute-force the App :' . $request->ip()));
                return response()->json(['message' => '429 Too Many Requests'], 429, $headers);
            });
        });
    }
}
