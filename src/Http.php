<?php
declare(strict_types=1);

namespace Portal;

// Zugriff auf die Anfrage
final class Http
{
    public static function method(): string
    {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }

    public static function path(): string
    {
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    // Pfad mit Abfrage der Seite, von der die Anfrage kam, wenn sie von hier stammt; sonst die Startseite
    public static function referrer(): string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $base = rtrim((string) Config::get('base_url'), '/');
        if ($ref === '' || !str_starts_with($ref, $base . '/')) {
            return '/';
        }
        return substr($ref, strlen($base));
    }

    // Formularfeld als Text; alles andere (Felder als Array, ungültiges UTF-8) gilt als leer
    public static function post(string $key): string
    {
        return self::text($_POST[$key] ?? '');
    }

    public static function query(string $key): string
    {
        return self::text($_GET[$key] ?? '');
    }

    private static function text(mixed $v): string
    {
        return is_string($v) && preg_match('//u', $v) ? $v : '';
    }

    // IP-Adressen werden nie im Klartext gespeichert. Bei IPv6 zählt das Netz (/64), nicht das einzelne Gerät.
    public static function ipHash(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $bin = @inet_pton($ip);
        if ($bin !== false && strlen($bin) === 16) {
            $ip = bin2hex(substr($bin, 0, 8));
        }
        return Crypto::mac('ip', $ip);
    }

    public static function setCookie(string $name, string $value, int $expires = 0): void
    {
        setcookie(self::cookieName($name), $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => Config::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::cookieName($name)] = $value;
    }

    public static function cookie(string $name): string
    {
        return self::text($_COOKIE[self::cookieName($name)] ?? '');
    }

    // __Host-: Der Browser nimmt das Cookie nur per HTTPS und nur von genau dieser Domain an
    private static function cookieName(string $name): string
    {
        return (Config::isHttps() ? '__Host-' : '') . $name;
    }

    // Anfragen fremder Seiten erkennen, soweit der Browser die Herkunft meldet
    public static function isCrossSite(): bool
    {
        $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
        if ($site !== '' && $site !== 'same-origin' && $site !== 'none') {
            return true;
        }
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        return $origin !== '' && $origin !== rtrim((string) Config::get('base_url'), '/');
    }
}
