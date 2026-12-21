<?php
declare(strict_types=1);

namespace Portal;

use Throwable;

// Portal languages. German is in the code; lang/en.php and lang/fr.php map every German text
// to its translation. If one is missing, the German text appears. The admin area stays German.
final class Lang
{
    // Each language is named in the menu the way it calls itself
    public const NAMES = ['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français'];

    private static ?string $current = null;
    private static array $dicts = [];

    // Chosen language (cookie), otherwise the browser language, otherwise German
    public static function current(): string
    {
        if (self::$current === null) {
            try {
                $chosen = Http::cookie('lang');
            } catch (Throwable) {
                $chosen = ''; // without configuration, e.g. on the error page
            }
            self::$current = isset(self::NAMES[$chosen]) ? $chosen : self::negotiate((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        }
        return self::$current;
    }

    public static function use(string $lang): void
    {
        self::$current = isset(self::NAMES[$lang]) ? $lang : 'de';
    }

    // Do something in another language, e.g. an email to an account with its own language
    public static function with(string $lang, callable $fn): mixed
    {
        $before = self::current();
        self::use($lang);
        try {
            return $fn();
        } finally {
            self::$current = $before;
        }
    }

    // Accept-Language: the preferred one among the offered languages
    public static function negotiate(string $header): string
    {
        $best = 'de';
        $weight = 0.0;
        foreach (explode(',', $header) as $part) {
            if (!preg_match('/^\s*([a-z]{1,8})(?:-[a-z0-9]{1,8})*\s*(?:;\s*q\s*=\s*([01](?:\.[0-9]{0,3})?))?\s*$/i', $part, $m)) {
                continue;
            }
            $lang = strtolower($m[1]);
            $q = isset($m[2]) && $m[2] !== '' ? (float) $m[2] : 1.0;
            if (isset(self::NAMES[$lang]) && $q > $weight) {
                [$best, $weight] = [$lang, $q];
            }
        }
        return $best;
    }

    // Text in the current language; {name} etc. are replaced
    public static function t(string $text, array $vars = []): string
    {
        $lang = self::current();
        if ($lang !== 'de') {
            $text = self::dict($lang)[$text] ?? $text;
        }
        $pairs = [];
        foreach ($vars as $key => $value) {
            $pairs['{' . $key . '}'] = (string) $value;
        }
        return $pairs ? strtr($text, $pairs) : $text;
    }

    public static function dict(string $lang): array
    {
        return self::$dicts[$lang] ??= is_file($file = PORTAL_ROOT . "/lang/$lang.php") ? (array) require $file : [];
    }

    // Target of the language switch: back to the same page. After a submitted form, the page before it.
    public static function switchUrl(string $lang): string
    {
        $back = Http::method() === 'GET' ? (string) ($_SERVER['REQUEST_URI'] ?? '/') : Http::referrer();
        return '/language/' . $lang . (self::safeBack($back) !== '/' ? '?back=' . rawurlencode($back) : '');
    }

    // Only addresses on this site: a path without // or \ at the start; in the query after ? a / is harmless
    public static function safeBack(string $path): string
    {
        return preg_match('#^/(?![/\\\\])[A-Za-z0-9/_.~%-]*(\?[A-Za-z0-9=&%._~+/:,-]*)?$#', $path) ? $path : '/';
    }
}
