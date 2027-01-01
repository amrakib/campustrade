<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\RejectBrokenText;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(prepend: RejectBrokenText::class);
        $middleware->alias(['admin' => EnsureAdmin::class]); // F19/F20 admin pages
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
