<?php
declare(strict_types=1);

namespace Portal;

use DateTimeImmutable;
use DateTimeZone;

final class View
{
    // Template without the frame. If there is a version for the language (privacy.en.php), it is used.
    public static function render(string $view, array $data = []): string
    {
        $file = PORTAL_ROOT . "/views/$view." . Lang::current() . '.php';
        $file = is_file($file) ? $file : PORTAL_ROOT . "/views/$view.php";
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    // Template inside the page frame; the template may set $title and $wide
    public static function page(string $view, array $data = []): string
    {
        $content = self::render($view, $data);
        return self::render('layout', ['content' => $content, 'title' => $data['title'] ?? '', 'user' => Session::user()]);
    }

    // $format: 'date', 'datetime' (depending on the language) or a custom format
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

    // Thousands separators as usual in the language: 186.335, 186,335, 186 335
    // Value for a datetime-local field (German time) from a UTC time
    public static function dateInput(?string $utc): string
    {
        return $utc ? (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Berlin'))->format('Y-m-d\TH:i') : '';
    }

    // Address of the current page with some query parameters changed; null removes one
    public static function query(array $changes): string
    {
        $params = array_filter(array_merge($_GET, $changes), fn ($v): bool => $v !== null && $v !== '');
        return Http::path() . ($params ? '?' . http_build_query($params) : '');
    }

    public static function number(int $n): string
    {
        return number_format($n, 0, '', ['de' => '.', 'en' => ',', 'fr' => "\u{202F}"][Lang::current()]);
    }
}
