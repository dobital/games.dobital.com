<?php
declare(strict_types=1);

namespace Portal;

// Access to the request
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

    // Path and query of the page the request came from, if it is on this site; otherwise the home page
    public static function referrer(): string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $base = rtrim((string) Config::get('base_url'), '/');
        if ($ref === '' || !str_starts_with($ref, $base . '/')) {
            return '/';
        }
        return substr($ref, strlen($base));
    }

    // Form field as text; anything else (array fields, invalid UTF-8) counts as empty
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

    // IP addresses are never stored in plain text. For IPv6 the network (/64) counts, not the single device.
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

    // __Host-: the browser only accepts the cookie over HTTPS and only from exactly this domain
    private static function cookieName(string $name): string
    {
        return (Config::isHttps() ? '__Host-' : '') . $name;
    }

    // Detect requests from other sites, as far as the browser reports the origin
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
