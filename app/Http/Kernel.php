<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    // ✅ Aquí va la declaración de middlewareGroups
    protected $middlewareGroups = [
        'api' => [
            //\Illuminate\Http\Middleware\HandleCors::class,
            // otros middleware...
            //\App\Http\Middleware\SetTenantConnection::class,
        ],
    ];
    protected $routeMiddleware = [
        // Otros middlewares...
        'jwt.auth' => \App\Http\Middleware\JwtMiddleware::class,
        'jwt.verify' => \App\Http\Middleware\JwtMiddleware::class,
        'premium' => \App\Http\Middleware\CheckPremium::class,

    ];

    // Otros métodos y propiedades...
}
