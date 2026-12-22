<?php
declare(strict_types=1);

namespace Portal;

// Logins are stored in the database: individually visible and revocable at any time. The cookie holds a
// random value, the database only its hash.
final class Session
{
    private const SHORT = 12 * 3600;       // without "stay logged in": 12 hours after the last use
    private const LONG = 30 * 86400;       // with it: 30 days after the last use …
    private const LONG_MAX = 180 * 86400;  // … but at most half a year

    private static ?array $row = null;
    private static bool $loaded = false;

    public static function start(int $userId, bool $remember, bool $mfa): void
    {
        self::destroy(); // never reuse a session that was brought along
        $token = Crypto::token();
        $life = $remember ? self::LONG : self::SHORT;
        $agent = substr(preg_replace('/[^\x20-\x7e]/', '', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 190);
        Db::run('INSERT INTO sessions (id_hash, user_id, remember, mfa, user_agent, created_at, last_seen_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [Crypto::hash($token), $userId, $remember, $mfa, $agent, Db::time(), Db::time(), Db::time($life)]);
        Db::run('UPDATE users SET last_login_at = ? WHERE id = ?', [Db::time(), $userId]);
        Http::setCookie('sid', $token, $remember ? time() + $life : 0);
        Csrf::rotate();
        self::$loaded = false;
    }

    private static function load(): ?array
    {
        if (self::$loaded) {
            return self::$row;
        }
        self::$loaded = true;
        self::$row = null;
        $token = Http::cookie('sid');
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }
        $row = Db::one("SELECT u.*, s.id_hash AS session_id, s.remember AS session_remember, s.mfa AS session_mfa,
                s.created_at AS session_created, s.last_seen_at AS session_seen
            FROM sessions s JOIN users u ON u.id = s.user_id
            WHERE s.id_hash = ? AND s.expires_at > ? AND u.status = 'active'", [Crypto::hash($token), Db::time()]);
        if (!$row) {
            return null;
        }
        // extend the lifetime at most every five minutes
        if (strtotime($row['session_seen']) < time() - 300) {
            $life = $row['session_remember'] ? self::LONG : self::SHORT;
            $end = min(time() + $life, strtotime($row['session_created']) + self::LONG_MAX);
            Db::run('UPDATE sessions SET last_seen_at = ?, expires_at = ? WHERE id_hash = ?', [Db::time(), gmdate('Y-m-d H:i:s', $end), $row['session_id']]);
            if ($row['session_remember']) {
                Http::setCookie('sid', $token, $end);
            }
        }
        return self::$row = $row;
    }

    public static function user(): ?array
    {
        return self::load();
    }

    // Reload the account after it was changed
    public static function refresh(): void
    {
        self::$loaded = false;
    }

    public static function setMfa(): void
    {
        if ($row = self::load()) {
            Db::run('UPDATE sessions SET mfa = 1 WHERE id_hash = ?', [$row['session_id']]);
            self::refresh();
        }
    }

    // Admin role and logged in with two-factor
    public static function isAdmin(): bool
    {
        $u = self::load();
        return $u !== null && Users::role($u) === 'admin' && $u['totp_secret'] !== null && (bool) $u['session_mfa'];
    }

    // Admin role, also without two-factor login: sees every game, whatever its stage
    public static function hasAdminRole(): bool
    {
        $u = self::load();
        return $u !== null && Users::role($u) === 'admin';
    }

    // Test player or admin: may see and play games in the test stage
    public static function isTester(): bool
    {
        $u = self::load();
        return $u !== null && Users::isTester($u);
    }

    public static function destroy(): void
    {
        $token = Http::cookie('sid');
        if ($token !== '') {
            Db::run('DELETE FROM sessions WHERE id_hash = ?', [Crypto::hash($token)]);
            Http::setCookie('sid', '', 1);
            Csrf::rotate();
        }
        self::$loaded = true;
        self::$row = null;
    }

    public static function destroyOthers(): void
    {
        if ($row = self::load()) {
            Db::run('DELETE FROM sessions WHERE user_id = ? AND id_hash <> ?', [$row['id'], $row['session_id']]);
        }
    }

    public static function destroyAll(int $userId): void
    {
        Db::run('DELETE FROM sessions WHERE user_id = ?', [$userId]);
    }

    // Readable device name for the session list
    public static function device(string $agent): string
    {
        $pick = function (array $map) use ($agent): string {
            foreach ($map as $needle => $label) {
                if (str_contains($agent, $needle)) {
                    return $label;
                }
            }
            return '';
        };
        $browser = $pick(['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari']);
        $system = $pick(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux']);
        $browser = $browser ?: t('Unbekannter Browser');
        return $system ? t('{browser} auf {system}', ['browser' => $browser, 'system' => $system]) : $browser;
    }
}
