<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'force.password' => \App\Http\Middleware\EnsurePasswordChanged::class,
            'admin.utama'    => \App\Http\Middleware\AdminUtamaOnly::class,
            'role'           => \App\Http\Middleware\EnsureRole::class,
            'db.role' => \App\Http\Middleware\UseRoleDatabaseConnection::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpException $exception, Request $request) {
            if (! ($exception->getPrevious() instanceof TokenMismatchException)
                || ! $request->routeIs('login.post') || $request->expectsJson()) {
                return null;
            }

            return to_route('login')->with('status', 'Sesi login sudah kedaluwarsa. Silakan masukkan kembali username dan kata sandi.');
        });
    })->create();
