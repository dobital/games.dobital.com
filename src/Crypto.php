<?php
declare(strict_types=1);

namespace Portal;

// Zufallstoken, Prüfsummen mit Schlüssel und Verschlüsselung. Jeder Zweck bekommt einen eigenen Schlüssel.
final class Crypto
{
    private static function key(string $purpose): string
    {
        return hash_hkdf('sha256', (string) hex2bin((string) Config::get('app_key')), 32, 'portal:' . $purpose);
    }

    public static function token(): string
    {
        return bin2hex(random_bytes(32));
    }

    // Token stehen nur so in der Datenbank. Sie haben 256 Bit Zufall, ein schneller Hash genügt.
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function mac(string $purpose, string $data): string
    {
        return hash_hmac('sha256', $data, self::key($purpose));
    }

    public static function encrypt(string $purpose, string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key($purpose)));
    }

    public static function decrypt(string $purpose, string $box): ?string
    {
        $raw = (string) base64_decode($box, true);
        if (strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key($purpose));
        return $plain === false ? null : $plain;
    }
}
