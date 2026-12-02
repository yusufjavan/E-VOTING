<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Tambahkan header keamanan berlapis ke setiap respons web.
     *
     * - X-Frame-Options / frame-ancestors: cegah clickjacking (mis. tombol
     *   "Kirim Suara" ditumpangi iframe tersembunyi).
     * - Content-Security-Policy: lapisan pertahanan tambahan. Skrip hanya boleh
     *   dari origin sendiri (skrip EKSTERNAL berbahaya diblokir); object/base/form
     *   dikunci. 'unsafe-inline'/'unsafe-eval' pada script-src diperlukan karena
     *   UI memakai handler inline + Alpine.js — pertahanan XSS utama tetap pada
     *   auto-escaping Blade. Hanya aktif di produksi agar hot-reload Vite (dev)
     *   tidak terganggu.
     * - HSTS: paksa browser selalu memakai HTTPS (PRD §8).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isProduction = app()->environment('production');

        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($isProduction) {
            $headers['Content-Security-Policy'] = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data:",
                "font-src 'self'",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]);

            // Hanya kirim HSTS pada koneksi HTTPS (aman di belakang proxy TLS).
            if ($request->isSecure()) {
                $headers['Strict-Transport-Security'] = 'max-age=15552000';
            }
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
