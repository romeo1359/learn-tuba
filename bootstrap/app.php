<?php

use App\Http\Middleware\AdminSecurityHeaders;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RequireAdminMfa;
use App\Http\Middleware\RequireHttps;
use App\Http\Middleware\RequirePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active.account' => EnsureActiveAccount::class,
            'admin.mfa' => RequireAdminMfa::class,
            'https.only' => RequireHttps::class,
            'admin.headers' => AdminSecurityHeaders::class,
            'permission' => RequirePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
