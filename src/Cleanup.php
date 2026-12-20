<?php
declare(strict_types=1);

namespace Portal;

// Löscht, was nicht mehr gebraucht wird. Läuft per Cron und zur Sicherheit gelegentlich nach einer Anfrage.
final class Cleanup
{
    public static function run(): void
    {
        $now = microtime(true);
        Db::run("DELETE FROM users WHERE status = 'pending' AND created_at < ?", [Db::time(-Users::CONFIRM_HOURS * 3600)]);
        Db::run('DELETE FROM tokens WHERE expires_at < ?', [Db::time()]);
        Db::run('DELETE FROM invites WHERE accepted_at IS NULL AND created_at < ?', [Db::time(-Invites::KEEP_DAYS * 86400)]);
        Db::run('DELETE FROM sessions WHERE expires_at < ?', [Db::time()]);
        Db::run('DELETE FROM name_holds WHERE until < ?', [Db::time()]);
        Db::run('DELETE FROM rate_hits WHERE hit_at < ?', [time() - 86400]);
        Db::run('DELETE FROM scores WHERE user_id IS NULL AND created_at < ?', [Db::time(-Scores::GUEST_HOURS * 3600)]);
        Db::run("DELETE FROM runs WHERE started < ? OR (status <> 'done' AND started < ?)", [$now - 7 * 86400, $now - 86400]);
        Db::run('DELETE FROM audit_log WHERE created_at < ?', [Db::time(-365 * 86400)]);
    }

    public static function occasionally(): void
    {
        if (random_int(1, 200) === 1) {
            self::run();
        }
    }
}
