<?php
declare(strict_types=1);

namespace Portal;

use DateTimeImmutable;
use DateTimeZone;

final class View
{
    // Vorlage ohne Rahmen. Gibt es eine eigene Fassung für die Sprache (privacy.en.php), gilt diese.
    public static function render(string $view, array $data = []): string
    {
        $file = PORTAL_ROOT . "/views/$view." . Lang::current() . '.php';
        $file = is_file($file) ? $file : PORTAL_ROOT . "/views/$view.php";
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    // Vorlage im Seitenrahmen; die Vorlage darf $title und $wide setzen
    public static function page(string $view, array $data = []): string
    {
        $content = self::render($view, $data);
        return self::render('layout', ['content' => $content, 'title' => $data['title'] ?? '', 'user' => Session::user()]);
    }

    // $format: 'date', 'datetime' (je nach Sprache) oder ein eigenes Format
    public static function date(?string $utc, string $format = 'date'): string
    {
        if (!$utc) {
            return '–';
        }
        $day = Lang::current() === 'de' ? 'd.m.Y' : 'd/m/Y';
        $format = match ($format) {
            'date' => $day,
            'datetime' => "$day H:i",
            default => $format,
        };
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Berlin'))->format($format);
    }

    // Tausender wie in der Sprache üblich: 186.335, 186,335, 186 335
    public static function number(int $n): string
    {
        return number_format($n, 0, '', ['de' => '.', 'en' => ',', 'fr' => "\u{202F}"][Lang::current()]);
    }
}
