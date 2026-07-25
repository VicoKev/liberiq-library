<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ThemeInitScript;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // `pnpm run dev` serves assets from Vite's own dev server (a different origin, e.g.
        // 127.0.0.1:5173) instead of /build — without allow-listing it here, the browser
        // silently blocks every dev script/stylesheet/HMR socket and the UI renders unstyled
        // and inert. Laravel's Vite plugin writes public/hot with that origin only while the
        // dev server is running, so production (where the file never exists) stays untouched.
        $viteDevServerOrigin = $this->viteDevServerOrigin();

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // camera=(self) powers the barcode scanner at the circulation desk and on the copy form —
        // still same-origin only, and getUserMedia() itself still prompts the user for consent.
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            // 'unsafe-eval' is required by Alpine.js (bundled with Livewire), which evaluates
            // x-on/x-data expressions via `new Function(...)`. The theme-init script is inlined
            // (not an external file) to avoid a flash of the wrong theme, so its exact hash is
            // allow-listed instead of using 'unsafe-inline' for all scripts.
            "script-src 'self' 'unsafe-eval' '".ThemeInitScript::cspHash()."'".($viteDevServerOrigin ? " {$viteDevServerOrigin}" : ''),
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net".($viteDevServerOrigin ? " {$viteDevServerOrigin}" : ''),
            "font-src 'self' https://fonts.bunny.net",
            // tile.openstreetmap.org serves the map tiles for the branch location picker.
            "img-src 'self' data: https://tile.openstreetmap.org",
            "connect-src 'self'".($viteDevServerOrigin ? " {$viteDevServerOrigin} ".str_replace('http', 'ws', $viteDevServerOrigin) : ''),
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function viteDevServerOrigin(): ?string
    {
        $hotFile = public_path('hot');

        if (! is_file($hotFile)) {
            return null;
        }

        $origin = mb_trim((string) file_get_contents($hotFile));

        return $origin !== '' ? $origin : null;
    }
}
