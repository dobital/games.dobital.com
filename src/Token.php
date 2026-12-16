<?php
declare(strict_types=1);

namespace Portal;

// Einmal-Token (E-Mail-Links, Zwischenschritt der Zwei-Faktor-Anmeldung)
final class Token
{
    // Ein neues Token macht ältere mit demselben Zweck ungültig
    public static function create(int $userId, string $purpose, int $seconds, ?string $data = null): string
    {
        $token = Crypto::token();
        self::clear($userId, $purpose);
        Db::run('INSERT INTO tokens (token_hash, user_id, purpose, data, expires_at) VALUES (?, ?, ?, ?, ?)',
            [Crypto::hash($token), $userId, $purpose, $data, Db::time($seconds)]);
        return $token;
    }

    // Token samt Konto, ohne es zu verbrauchen
    public static function find(string $token, string $purpose): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }
        return Db::one('SELECT u.*, t.data AS token_data, t.token_hash FROM tokens t JOIN users u ON u.id = t.user_id
            WHERE t.token_hash = ? AND t.purpose = ? AND t.expires_at > ?', [Crypto::hash($token), $purpose, Db::time()]);
    }

    // Verbraucht das Token; nur ein Aufruf kann gewinnen
    public static function consume(string $token, string $purpose): bool
    {
        return Db::run('DELETE FROM tokens WHERE token_hash = ? AND purpose = ?', [Crypto::hash($token), $purpose])->rowCount() === 1;
    }

    public static function clear(int $userId, string $purpose): void
    {
        Db::run('DELETE FROM tokens WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
    }
}
