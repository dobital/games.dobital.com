<?php
declare(strict_types=1);

namespace Portal;

// Symbole der Kopfzeile als SVG. Linien in der Textfarbe, damit sie im hellen und dunklen Design passen.
final class Icons
{
    private const PATHS = [
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'gear' => '<path d="M10.3 4.6L10.6 2.1L13.4 2.1L13.7 4.6L16.0 5.6L18.0 4.0L20.0 6.0L18.4 8.0L19.4 10.3L21.9 10.6L21.9 13.4L19.4 13.7L18.4 16.0L20.0 18.0L18.0 20.0L16.0 18.4L13.7 19.4L13.4 21.9L10.6 21.9L10.3 19.4L8.0 18.4L6.0 20.0L4.0 18.0L5.6 16.0L4.6 13.7L2.1 13.4L2.1 10.6L4.6 10.3L5.6 8.0L4.0 6.0L6.0 4.0L8.0 5.6Z"/><circle cx="12" cy="12" r="3"/>',
        'login' => '<path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>',
        'logout' => '<path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
        'moon' => '<path d="M20.5 14.1A8.5 8.5 0 1 1 9.9 3.5a6.8 6.8 0 0 0 10.6 10.6z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2.5M12 19.5V22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M2 12h2.5M19.5 12H22M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/>',
    ];

    public static function svg(string $name, string $class = ''): string
    {
        return '<svg class="i ' . $class . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . self::PATHS[$name] . '</svg>';
    }

    // Fahnen für die Sprachwahl; Englisch zeigt den Union Jack
    public static function flag(string $lang): string
    {
        static $n = 0;
        $id = 'uj' . ++$n;
        $inner = match ($lang) {
            'de' => '<path fill="#000" d="M0 0h60v10H0z"/><path fill="#d00" d="M0 10h60v10H0z"/><path fill="#ffce00" d="M0 20h60v10H0z"/>',
            'fr' => '<path fill="#002395" d="M0 0h20v30H0z"/><path fill="#fff" d="M20 0h20v30H20z"/><path fill="#ed2939" d="M40 0h20v30H40z"/>',
            default => '<clipPath id="' . $id . '"><path d="M30 15h30v15zv15H0zH0V0zV0h30z"/></clipPath>'
                . '<path fill="#012169" d="M0 0h60v30H0z"/><path stroke="#fff" stroke-width="6" d="M0 0l60 30m0-30L0 30"/>'
                . '<path stroke="#c8102e" stroke-width="4" clip-path="url(#' . $id . ')" d="M0 0l60 30m0-30L0 30"/>'
                . '<path stroke="#fff" stroke-width="10" d="M30 0v30M0 15h60"/><path stroke="#c8102e" stroke-width="6" d="M30 0v30M0 15h60"/>',
        };
        return '<svg class="flag" viewBox="0 0 60 30" width="26" height="16" preserveAspectRatio="none" aria-hidden="true">' . $inner . '</svg>';
    }
}
