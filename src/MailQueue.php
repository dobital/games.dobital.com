<?php
declare(strict_types=1);

namespace Portal;

use Throwable;

// Warteschlange für alle E-Mails. Einzelne Nachrichten (Bestätigung, Passwort …) gehen direkt nach der
// Antwort an den Browser raus, Newsletter in Portionen per Cron. Fehlschläge werden später wiederholt.
final class MailQueue
{
    private const MAX_ATTEMPTS = 5;
    private static bool $pending = false;

    // Der Inhalt enthält Einmal-Links und liegt deshalb bis zum Versand verschlüsselt in der Datenbank
    public static function push(string $to, string $subject, array $blocks): void
    {
        $payload = json_encode(['to' => $to, 'mail' => Mailer::compose($subject, $blocks)], JSON_THROW_ON_ERROR);
        Db::run('INSERT INTO mail_queue (payload, not_before, created_at) VALUES (?, ?, ?)', [Crypto::encrypt('mail', $payload), Db::time(), Db::time()]);
        self::$pending = true;
    }

    // Nach der Antwort: die gerade entstandenen Nachrichten verschicken
    public static function flush(): void
    {
        if (self::$pending) {
            self::$pending = false;
            self::run(5, false);
        }
    }

    // Verschickt fällige Nachrichten. Jede wird vorher reserviert, zwei gleichzeitige Läufe stören sich nicht.
    public static function run(int $limit, bool $newsletters = true): int
    {
        $claim = bin2hex(random_bytes(16));
        $filter = $newsletters ? '' : 'AND newsletter_id IS NULL';
        Db::run("UPDATE mail_queue SET claim = ?, claimed_until = ? WHERE not_before <= ? AND (claimed_until IS NULL OR claimed_until < ?) $filter
            ORDER BY (newsletter_id IS NULL) DESC, id LIMIT " . $limit, [$claim, Db::time(600), Db::time(), Db::time()]);
        $sent = 0;
        foreach (Db::all('SELECT * FROM mail_queue WHERE claim = ? ORDER BY id', [$claim]) as $row) {
            try {
                $ok = $row['newsletter_id'] === null ? self::sendSingle($row) : Newsletter::sendTo((int) $row['newsletter_id'], (int) $row['user_id']);
                self::done($row, $ok ? 'sent' : 'skipped');
                $sent += $ok ? 1 : 0;
            } catch (Throwable $e) {
                self::retry($row, $e);
            }
        }
        Smtp::close();
        Newsletter::finish();
        return $sent;
    }

    private static function sendSingle(array $row): bool
    {
        $data = json_decode((string) Crypto::decrypt('mail', (string) $row['payload']), true);
        if (!is_array($data)) {
            return false; // app_key wurde geändert, nicht mehr lesbar
        }
        Mailer::send($data['to'], $data['mail']);
        return true;
    }

    private static function done(array $row, string $column): void
    {
        Db::run('DELETE FROM mail_queue WHERE id = ?', [$row['id']]);
        if ($row['newsletter_id'] !== null) {
            Db::run("UPDATE newsletters SET $column = $column + 1 WHERE id = ?", [$row['newsletter_id']]);
        }
    }

    private static function retry(array $row, Throwable $e): void
    {
        error_log('E-Mail-Versand: ' . $e->getMessage());
        $attempts = (int) $row['attempts'] + 1;
        if ($attempts >= self::MAX_ATTEMPTS) {
            self::done($row, 'failed');
            return;
        }
        // 2, 8, 32, 128 Minuten warten
        Db::run('UPDATE mail_queue SET attempts = ?, not_before = ?, claim = NULL, claimed_until = NULL, last_error = ? WHERE id = ?',
            [$attempts, Db::time(120 * 4 ** ($attempts - 1)), substr((string) preg_replace('/[^\x20-\x7e]/', '?', $e->getMessage()), 0, 190), $row['id']]);
    }
}
