<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            '/api/*'
        ]);

        $middleware->alias([
            'integracao.access' => \App\Http\Middleware\IntegracaoAcessoAuthenticate::class,
        ]);

        $middleware->api(prepend: [
            \App\Http\Middleware\AuthCookieToBearer::class,
        ]);

        $middleware->api(append: [
            \App\Http\Middleware\EnforceMobileRegisterAccess::class,
            \App\Http\Middleware\CheckPermissao::class,
            \App\Http\Middleware\RequireAuthContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
