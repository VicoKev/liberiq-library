<?php

declare(strict_types=1);

namespace App\Support;

final class ThemeInitScript
{
    /**
     * Applies the persisted (or OS-detected) color theme before first paint.
     * Kept inline (never an external <script src>) so it runs synchronously
     * with zero network latency — an external file reintroduces a flash of
     * the wrong theme while it's being fetched.
     *
     * Re-applied on every `livewire:navigated` event too: wire:navigate swaps
     * the page via a morph of freshly server-rendered (theme-less) HTML, which
     * strips the "dark" class again after the very first paint, and it never
     * re-runs a page's inline scripts — without this listener every SPA
     * transition (e.g. the post-login redirect) would silently drop back to
     * light mode regardless of the OS/stored preference.
     */
    public const string JS = <<<'JS'
        function applyStoredTheme() {
            document.documentElement.classList.toggle(
                'dark',
                localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)
            );
        }
        applyStoredTheme();
        document.addEventListener('livewire:navigated', applyStoredTheme);
        JS;

    public static function cspHash(): string
    {
        return 'sha256-'.base64_encode(hash('sha256', self::JS, true));
    }
}
