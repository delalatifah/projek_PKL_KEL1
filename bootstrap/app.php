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
    ->withMiddleware(function (Middleware $middleware) {
        // TAMBAHKAN BARIS INI UNTUK MENDAFTARKAN ROLE & RBAC MIDDLEWARE
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'rbac' => \App\Http\Middleware\CheckRbacPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();