<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\ResolveCustomDomain::class);
        $middleware->alias([
            'admin'   => \App\Http\Middleware\EnsureAdmin::class,
            'noindex' => \App\Http\Middleware\NoIndex::class,
        ]);
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureNotSuspended::class);
        $middleware->preventRequestForgery(except: ['webhooks/*']);
        $middleware->web(prepend: [
            \App\Http\Middleware\EnsureInstalled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
