<?php

use App\Http\Middleware\RestoreVisitorAddress;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway's edge proxy terminates TLS and speaks to this container over the
        // private network from the 100.64.0.0/10 range. Only requests coming from
        // there may set X-Forwarded-For / X-Forwarded-Proto, so the application
        // generates https URLs and secure cookies for the public domain.
        $middleware->trustProxies(at: ['100.64.0.0/10']);

        // Starter stack addition: lets $request->ip() report the visitor instead of
        // Railway's edge node (runs after the proxy trust above is applied).
        $middleware->append(RestoreVisitorAddress::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
