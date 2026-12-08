<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'jwt.auth' => \App\Http\Middleware\JwtAuthenticate::class,
        ]);

        // Cookie JWT di-set dari route API (tanpa middleware enkripsi cookie)
        // lalu dibaca dari route web. Kecualikan dari enkripsi agar nilainya
        // konsisten di kedua jalur. (env() dipakai karena config belum siap
        // saat bootstrap middleware dikonfigurasi.)
        $middleware->encryptCookies(except: [
            (string) env('JWT_COOKIE', 'jwt_token'),
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\JwtAuthenticateOptional::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
