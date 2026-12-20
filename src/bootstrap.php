<?php
// Gemeinsamer Start für Web, Cron und Werkzeuge: Klassen laden, Fehler protokollieren, Zeitzone.
declare(strict_types=1);

const PORTAL_ROOT = __DIR__ . '/..';

error_reporting(E_ALL);
ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('UTC');

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'Portal\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

// Text in der Sprache des Besuchers, siehe Lang
function t(string $text, array $vars = []): string
{
    return Portal\Lang::t($text, $vars);
}

// Text sicher in HTML ausgeben
function e(string|int|float|null $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
