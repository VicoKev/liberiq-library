<?php

declare(strict_types=1);

use App\Support\ThemeInitScript;
use Illuminate\Support\Facades\File;

test('responses include hardened security headers', function () {
    $response = $this->get(route('login'));

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Content-Security-Policy');

    // Alpine.js (bundled with Livewire) evaluates x-on/x-data expressions via `new Function(...)`,
    // which the browser blocks unless the CSP allows it.
    expect($response->headers->get('Content-Security-Policy'))->toContain("'unsafe-eval'");
});

test('the theme-init script is inlined with zero latency and its CSP hash is correct', function () {
    // Regression guard: an external <script src="theme-init.js"> reintroduces a flash of the
    // wrong theme while the file is fetched, which is the bug this inline+hash setup fixes.
    $response = $this->get(route('login'));

    $response->assertSee(ThemeInitScript::JS, false);
    $response->assertDontSee('theme-init.js');

    expect($response->headers->get('Content-Security-Policy'))->toContain("'".ThemeInitScript::cspHash()."'");
});

test('the vite dev server origin is allow-listed in the csp only while it is running', function () {
    // Regression guard: `pnpm run dev` serves assets from a different origin (Vite's own dev
    // server). Without allow-listing it, the browser silently blocks every dev script,
    // stylesheet and HMR socket, and the whole UI renders unstyled and inert.
    $hotFile = public_path('hot');
    $existed = File::exists($hotFile);
    $original = $existed ? File::get($hotFile) : null;

    try {
        File::put($hotFile, 'http://127.0.0.1:5173');

        $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');

        expect($csp)->toContain('http://127.0.0.1:5173')
            ->toContain('ws://127.0.0.1:5173');

        File::delete($hotFile);

        $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');

        expect($csp)->not->toContain('5173');
    } finally {
        $existed ? File::put($hotFile, $original) : File::delete($hotFile);
    }
});

test('the theme is re-applied after every Livewire SPA navigation', function () {
    // Regression guard: wire:navigate morphs in freshly server-rendered (theme-less) HTML and
    // never re-runs a page's inline scripts, which silently dropped the "dark" class after every
    // SPA transition (e.g. the post-login redirect) unless we listen for livewire:navigated too.
    expect(ThemeInitScript::JS)->toContain("addEventListener('livewire:navigated'");
});
