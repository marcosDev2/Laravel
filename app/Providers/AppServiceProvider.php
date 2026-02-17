<?php

namespace App\Providers;

use App\Models\Auth\PersonalAccessToken;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        RateLimiter::for('auth-login', function (Request $request) {
            $cpf = preg_replace('/\D/', '', (string) $request->input('cpf', ''));

            return Limit::perMinute(5)
                ->by("login|{$request->ip()}|{$cpf}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de login. Tente novamente em instantes.',
                    ], 429);
                });
        });

        RateLimiter::for('auth-refresh', function (Request $request) {
            return Limit::perMinute(10)
                ->by("refresh|{$request->ip()}")
                ->response(function () {
                    return response()->json([
                        'message' => 'Muitas tentativas de refresh. Tente novamente em instantes.',
                    ], 429);
                });
        });
    }
}