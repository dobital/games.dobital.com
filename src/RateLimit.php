<?php
declare(strict_types=1);

namespace Portal;

// Begrenzung je Zeitfenster. Die Schlüssel (z. B. E-Mail-Adressen) stehen nur als Hash in der Datenbank.
final class RateLimit
{
    public static function exceeded(string $key, int $max, int $seconds): bool
    {
        $n = Db::value('SELECT COUNT(*) FROM rate_hits WHERE bucket = ? AND hit_at > ?', [self::bucket($key), time() - $seconds]);
        return (int) $n >= $max;
    }

    public static function hit(string $key): void
    {
        Db::run('INSERT INTO rate_hits (bucket, hit_at) VALUES (?, ?)', [self::bucket($key), time()]);
    }

    public static function clear(string $key): void
    {
        Db::run('DELETE FROM rate_hits WHERE bucket = ?', [self::bucket($key)]);
    }

    // Zählt den Versuch und bricht ab, wenn es zu viele sind
    public static function guard(string $key, int $max, int $seconds): void
    {
        if (self::exceeded($key, $max, $seconds)) {
            throw new HttpError(429, t('Zu viele Versuche. Bitte warte ein paar Minuten.'));
        }
        self::hit($key);
    }

    private static function bucket(string $key): string
    {
        return Crypto::mac('rate', $key);
    }
}
