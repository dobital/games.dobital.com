<?php
declare(strict_types=1);

namespace Portal;

use DateTimeImmutable;
use DateTimeZone;

final class View
{
    // Vorlage ohne Rahmen
    public static function render(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require PORTAL_ROOT . "/views/$view.php";
        return (string) ob_get_clean();
    }

    // Vorlage im Seitenrahmen; die Vorlage darf $title und $wide setzen
    public static function page(string $view, array $data = []): string
    {
        $content = self::render($view, $data);
        return self::render('layout', ['content' => $content, 'title' => $data['title'] ?? '', 'user' => Session::user()]);
    }

    public static function date(?string $utc, string $format = 'd.m.Y'): string
    {
        if (!$utc) {
            return '–';
        }
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Berlin'))->format($format);
    }

    public static function number(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}
