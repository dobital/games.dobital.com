<?php
declare(strict_types=1);

namespace Portal;

use Throwable;

// Sprachen des Portals. Deutsch steht im Code, lang/en.php und lang/fr.php ordnen jedem deutschen Text
// seine Übersetzung zu. Fehlt eine, erscheint der deutsche Text. Die Verwaltung bleibt deutsch.
final class Lang
{
    // Jede Sprache heißt in der Auswahl so, wie sie sich selbst nennt
    public const NAMES = ['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français'];

    private static ?string $current = null;
    private static array $dicts = [];

    // Gewählte Sprache (Cookie), sonst die Browsersprache, sonst Deutsch
    public static function current(): string
    {
        if (self::$current === null) {
            try {
                $chosen = Http::cookie('lang');
            } catch (Throwable) {
                $chosen = ''; // ohne Konfiguration, etwa auf der Fehlerseite
            }
            self::$current = isset(self::NAMES[$chosen]) ? $chosen : self::negotiate((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        }
        return self::$current;
    }

    public static function use(string $lang): void
    {
        self::$current = isset(self::NAMES[$lang]) ? $lang : 'de';
    }

    // Etwas in einer anderen Sprache erledigen, etwa eine E-Mail an ein Konto mit eigener Sprache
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

    // Accept-Language: die bevorzugte unter den angebotenen Sprachen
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

    // Text in der aktuellen Sprache; {name} usw. werden ersetzt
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

    // Ziel des Sprachwechsels: zurück auf dieselbe Seite. Nach einem abgeschickten Formular die Seite davor.
    public static function switchUrl(string $lang): string
    {
        $back = Http::method() === 'GET' ? (string) ($_SERVER['REQUEST_URI'] ?? '/') : Http::referrer();
        return '/sprache/' . $lang . (self::safeBack($back) !== '/' ? '?zurueck=' . rawurlencode($back) : '');
    }

    // Nur Adressen dieser Seite: Pfad ohne // oder \ am Anfang; in der Abfrage hinter ? ist / harmlos
    public static function safeBack(string $path): string
    {
        return preg_match('#^/(?![/\\\\])[A-Za-z0-9/_.~%-]*(\?[A-Za-z0-9=&%._~+/:,-]*)?$#', $path) ? $path : '/';
    }
}
