<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;

return Application::configure(basePath: dirname(__DIR__))
    ->withMiddleware(function (Middleware $middleware): void {
        // CORS debe correr ANTES que cualquier otro middleware, incluidos
        // los de autenticación. Si un JWT middleware responde 401 antes de
        // que HandleCors ponga las cabeceras, el navegador ve un error de
        // CORS en lugar del 401.
        $middleware->prepend(HandleCors::class);

        $middleware->alias([
            'jwt.verify'    => \App\Http\Middleware\JwtMiddleware::class,
            'jwt.app'       => \App\Http\Middleware\AppJwtMiddleware::class,
            'jwt.validator' => \App\Http\Middleware\ValidatorJwtMiddleware::class,
            'role'          => \App\Http\Middleware\RoleMiddleware::class,
            'module'        => \App\Http\Middleware\ModuleMiddleware::class,
        ]);
    })
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
