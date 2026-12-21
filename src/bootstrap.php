<?php
// Shared start for web, cron and tools: load classes, log errors, time zone.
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

// Text in the visitor's language, see Lang
function t(string $text, array $vars = []): string
{
    return Portal\Lang::t($text, $vars);
}

// Output text safely in HTML
function e(string|int|float|null $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
