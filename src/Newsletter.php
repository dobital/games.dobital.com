<?php
declare(strict_types=1);

namespace Portal;

// Newsletter: subscription with proof, sending in batches via the queue, one-click unsubscribe.
final class Newsletter
{
    // Wording of the consent; it is stored with every subscription.
    // 16 years: only from then on is the consent valid without the parents (Art. 8 GDPR).
    public const WORDING = 'Ich möchte per Mail Neuigkeiten zu Spielen, Leveln und Aktionen bekommen. Ich bin mindestens 16 Jahre alt.';

    // Wording in the visitor's language; this is also the form stored as proof
    public static function wording(): string
    {
        return t(self::WORDING);
    }

    // Only for accounts with a confirmed address. This is the second step of the double opt-in.
    public static function subscribe(int $userId, string $source): void
    {
        self::set($userId, true, $source);
    }

    public static function unsubscribe(int $userId, string $source): void
    {
        self::set($userId, false, $source);
    }

    private static function set(int $userId, bool $on, string $source): void
    {
        $changed = Db::run("UPDATE users SET newsletter = ? WHERE id = ? AND newsletter <> ? AND status = 'active'", [$on, $userId, $on])->rowCount();
        if ($changed) {
            Db::run('INSERT INTO consents (user_id, type, granted, wording, source, ip_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$userId, 'newsletter', $on, $on ? self::wording() : 'Abmeldung', $source, Http::ipHash(), Db::time()]);
        }
    }

    public static function unsubscribeUrl(int $userId): string
    {
        return Config::url("/newsletter/unsubscribe?u=$userId&t=" . Crypto::mac('unsubscribe', (string) $userId));
    }

    public static function checkUnsubscribe(string $userId, string $mac): ?array
    {
        if (!ctype_digit($userId) || !hash_equals(Crypto::mac('unsubscribe', $userId), $mac)) {
            return null;
        }
        return Users::byId((int) $userId);
    }

    public static function recipients(): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM users WHERE newsletter = 1 AND status = 'active'");
    }

    // Release a draft for sending. Every recipient enters the queue exactly once.
    public static function queue(int $id): bool
    {
        return Db::tx(function () use ($id): bool {
            if (Db::run("UPDATE newsletters SET status = 'sending', started_at = ? WHERE id = ? AND status = 'draft'", [Db::time(), $id])->rowCount() !== 1) {
                return false;
            }
            $n = Db::run("INSERT INTO mail_queue (newsletter_id, user_id, not_before, created_at)
                SELECT ?, id, ?, ? FROM users WHERE newsletter = 1 AND status = 'active'", [$id, Db::time(), Db::time()])->rowCount();
            Db::run('UPDATE newsletters SET recipients = ? WHERE id = ?', [$n, $id]);
            return true;
        });
    }

    // Footer and unsubscribe text in the recipient's language
    public static function compose(array $issue, array $user): array
    {
        return Lang::with($user['lang'] ?? 'de', fn () => self::composeNow($issue, $user));
    }

    private static function composeNow(array $issue, array $user): array
    {
        $url = self::unsubscribeUrl((int) $user['id']);
        $body = str_replace('{{name}}', $user['name'], $issue['body']);
        $footer = '<p style="margin:0 0 8px">' . e(t('Du bekommst diese E-Mail, weil du den Newsletter von Dobital Games bestellt hast.')) . ' <a href="' . e($url) . '" style="color:#51627a">' . e(t('Newsletter abbestellen')) . '</a></p>';
        return [
            'subject' => str_replace('{{name}}', $user['name'], $issue['subject']),
            'text' => Markup::text($body) . "\n\n" . t('Newsletter abbestellen') . ": $url" . Mailer::textFooter(),
            'html' => Mailer::frame(Markup::html($body), $footer),
            'headers' => [
                // Unsubscribe button in Gmail, Outlook and co. (RFC 8058)
                'List-Unsubscribe' => "<$url>",
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
                'List-Id' => 'Dobital Games Newsletter <newsletter.' . parse_url(Config::url(), PHP_URL_HOST) . '>',
                'Precedence' => 'bulk',
            ],
        ];
    }

    // One issue to one recipient. Anyone who has unsubscribed in the meantime no longer gets it.
    public static function sendTo(int $id, int $userId): bool
    {
        $issue = Db::one('SELECT * FROM newsletters WHERE id = ?', [$id]);
        $user = Db::one("SELECT * FROM users WHERE id = ? AND newsletter = 1 AND status = 'active'", [$userId]);
        if (!$issue || !$user) {
            return false;
        }
        Mailer::send($user['email'], self::compose($issue, $user));
        return true;
    }

    public static function finish(): void
    {
        Db::run("UPDATE newsletters n SET status = 'sent', finished_at = ? WHERE status = 'sending'
            AND NOT EXISTS (SELECT 1 FROM mail_queue q WHERE q.newsletter_id = n.id)", [Db::time()]);
    }
}
