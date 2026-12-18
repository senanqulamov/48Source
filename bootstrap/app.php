<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\RequirePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'perm' => RequirePermission::class,
            'active' => EnsureAccountActive::class,
            'api.key' => \App\Http\Middleware\ApiKeyAuth::class,
            'owner' => \App\Http\Middleware\EnsureOwner::class,
        ]);
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class, \App\Http\Middleware\SetTimezone::class, \App\Http\Middleware\TranslatePage::class, \App\Http\Middleware\AppLock::class, \App\Http\Middleware\KeepSessionSeen::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
