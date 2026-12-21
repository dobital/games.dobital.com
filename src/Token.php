<?php
declare(strict_types=1);

namespace Portal;

// One-time tokens (email links, intermediate step of two-factor login)
final class Token
{
    // A new token invalidates older ones with the same purpose
    public static function create(int $userId, string $purpose, int $seconds, ?string $data = null): string
    {
        $token = Crypto::token();
        self::clear($userId, $purpose);
        Db::run('INSERT INTO tokens (token_hash, user_id, purpose, data, expires_at) VALUES (?, ?, ?, ?, ?)',
            [Crypto::hash($token), $userId, $purpose, $data, Db::time($seconds)]);
        return $token;
    }

    // Token together with the account, without using it up
    public static function find(string $token, string $purpose): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }
        return Db::one('SELECT u.*, t.data AS token_data, t.token_hash FROM tokens t JOIN users u ON u.id = t.user_id
            WHERE t.token_hash = ? AND t.purpose = ? AND t.expires_at > ?', [Crypto::hash($token), $purpose, Db::time()]);
    }

    // Uses up the token; only one call can win
    public static function consume(string $token, string $purpose): bool
    {
        return Db::run('DELETE FROM tokens WHERE token_hash = ? AND purpose = ?', [Crypto::hash($token), $purpose])->rowCount() === 1;
    }

    public static function clear(int $userId, string $purpose): void
    {
        Db::run('DELETE FROM tokens WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
    }
}
