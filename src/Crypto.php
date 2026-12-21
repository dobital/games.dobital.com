<?php
declare(strict_types=1);

namespace Portal;

// Random tokens, keyed checksums and encryption. Every purpose gets its own key.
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

    // This is how tokens are stored in the database. They have 256 bits of randomness, so a fast hash is enough.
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
