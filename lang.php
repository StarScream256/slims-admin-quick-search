<?php
/**
 * Admin Quick Search (Ctrl+K) — Self-Contained Multi-Language Helper
 *
 * Looks up strings in plugins/admin_quick_search/lang/<locale>.php first,
 * then falls back to SLiMS's built-in __() gettext helper.
 */

if (!function_exists('aqs_locale')) {
    function aqs_locale(): string
    {
        global $sysconf;
        $raw = $_GET['select_lang']
            ?? $_COOKIE['select_lang']
            ?? ($sysconf['default_lang'] ?? 'en_US');

        return preg_replace('/[^a-zA-Z0-9_]/', '', (string) $raw) ?: 'en_US';
    }
}

if (!function_exists('aqst')) {
    function aqst(string $text): string
    {
        static $dict = null;
        static $loadedLocale = null;

        $locale = aqs_locale();

        if ($dict === null || $loadedLocale !== $locale) {
            $loadedLocale = $locale;
            $langFile = __DIR__ . '/lang/' . $locale . '.php';
            $dict = is_file($langFile) ? (require $langFile) : [];
            if (!is_array($dict)) {
                $dict = [];
            }
        }

        if (isset($dict[$text]) && $dict[$text] !== '') {
            return $dict[$text];
        }

        return function_exists('__') ? __($text) : $text;
    }
}
