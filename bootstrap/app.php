<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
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
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        // Header keamanan pada seluruh respons web (anti-clickjacking, dll).
        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        // Aplikasi berjalan di belakang reverse proxy (nginx) di server sewaan,
        // sehingga deteksi HTTPS & IP klien mengandalkan header X-Forwarded-*.
        // HANYA percayai proxy di jaringan privat (reverse proxy satu host / bridge
        // Docker). JANGAN gunakan '*': jika port container terjangkau langsung,
        // '*' membuat X-Forwarded-For/Proto bisa dipalsukan → throttle login bisa
        // ditembus dan deteksi HTTPS tertipu. Daftar bisa ditimpa lewat TRUSTED_PROXIES.
        $middleware->trustProxies(
            at: array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16')))),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
