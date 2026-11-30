<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Tambahkan header keamanan berlapis ke setiap respons web.
     *
     * - X-Frame-Options / frame-ancestors: cegah clickjacking (mis. tombol
     *   "Kirim Suara" ditumpangi iframe tersembunyi).
     * - Content-Security-Policy: lapisan anti-XSS — skrip hanya dari origin
     *   sendiri + nonce (skrip inline suntikan diblokir). Hanya di produksi
     *   agar hot-reload Vite saat pengembangan lokal tidak terganggu.
     * - HSTS: paksa browser selalu memakai HTTPS (PRD §8).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isProduction = app()->environment('production');

        // Nonce per-request; otomatis disematkan ke tag @vite dan dipakai
        // untuk skrip inline yang sah.
        if ($isProduction) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($isProduction) {
            $nonce = Vite::cspNonce();
            $scriptNonce = $nonce ? " 'nonce-{$nonce}'" : '';

            // Alpine.js mengevaluasi direktif via Function() → perlu 'unsafe-eval'.
            // Style inline (atribut style="...") → 'unsafe-inline' pada style-src.
            $headers['Content-Security-Policy'] = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-eval'{$scriptNonce}",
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
