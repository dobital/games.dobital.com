<?php
declare(strict_types=1);

namespace Portal;

use PDOException;

// Einladungen aus der Verwaltung. Der Link kommt per E-Mail, wer ihn öffnet, hat also Zugriff auf die Adresse:
// Das Konto ist damit gleich freigeschaltet, ohne zweite Bestätigung.
// Auf Wunsch gibt es neue Konten nur noch mit Einladung (meta 'registration' = 'invite').
final class Invites
{
    public const DAYS = 14;      // so lange gilt der Link
    public const KEEP_DAYS = 30; // ungenutzte Einladungen verschwinden ganz
    public const MESSAGE_MAX = 300;

    private static ?bool $open = null;

    // Kann sich jeder registrieren?
    public static function open(): bool
    {
        return self::$open ??= Db::meta('registration') !== 'invite';
    }

    public static function setOpen(bool $open): void
    {
        Db::setMeta('registration', $open ? 'open' : 'invite');
        self::$open = $open;
    }

    // Verschickt die Einladung; eine ältere an dieselbe Adresse wird dabei ungültig.
    // Liefert einen Fehlertext für die Verwaltung oder null.
    public static function send(array $admin, string $email, string $lang, string $message): ?string
    {
        $existing = Users::byEmail($email);
        if ($existing && $existing['status'] !== 'pending') {
            return 'Zu dieser Adresse gibt es schon ein Konto.';
        }
        $token = Crypto::token();
        Db::tx(function () use ($admin, $email, $lang, $message, $token): void {
            Db::run('DELETE FROM invites WHERE email = ? AND accepted_at IS NULL', [$email]);
            Db::run('INSERT INTO invites (email, token_hash, lang, message, invited_by, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$email, Crypto::hash($token), $lang, $message, $admin['id'], Db::time(), Db::time(self::DAYS * 86400)]);
        });
        Lang::with($lang, function () use ($email, $message, $token): void {
            $blocks = [t('Hallo,'), t('du bist zu Dobital Games eingeladen: selbst gebaute Spiele, direkt im Browser.')];
            if ($message !== '') {
                $blocks[] = $message;
            }
            $blocks[] = ['button' => t('Einladung annehmen'), 'url' => Config::url('/registrieren?einladung=' . $token)];
            $blocks[] = t('Mit dem Link legst du dein Konto an, eine weitere Bestätigung brauchst du nicht. Er gilt {days} Tage.', ['days' => self::DAYS]);
            $blocks[] = t('Kein Interesse? Dann brauchst du nichts zu tun. Deine Adresse löschen wir nach {keep} Tagen.', ['keep' => self::KEEP_DAYS]);
            MailQueue::push($email, t('Einladung zu Dobital Games'), $blocks);
        });
        return null;
    }

    // Offene, gültige Einladung zum Link
    public static function find(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }
        return Db::one('SELECT * FROM invites WHERE token_hash = ? AND accepted_at IS NULL AND expires_at > ?', [Crypto::hash($token), Db::time()]);
    }

    // Legt das Konto an und verbraucht die Einladung. Name und Passwort sind schon geprüft.
    // Liefert die Nummer des neuen Kontos, einen Fehlertext zum Namen oder null, wenn die Einladung nicht mehr gilt
    // (inzwischen angenommen, abgelaufen oder die Adresse hat schon ein Konto).
    public static function accept(string $token, string $name, string $password, bool $newsletter): int|string|null
    {
        $hash = Password::hash($password);
        try {
            $id = Db::tx(function () use ($token, $name, $hash): ?int {
                $invite = Db::one('SELECT * FROM invites WHERE token_hash = ? AND accepted_at IS NULL AND expires_at > ? FOR UPDATE', [Crypto::hash($token), Db::time()]);
                if (!$invite) {
                    return null;
                }
                $existing = Users::byEmail($invite['email']);
                if ($existing && $existing['status'] !== 'pending') {
                    Db::run('DELETE FROM invites WHERE id = ?', [$invite['id']]);
                    return null;
                }
                if ($existing) {
                    Db::run("DELETE FROM users WHERE id = ? AND status = 'pending'", [$existing['id']]);
                }
                Db::run("INSERT INTO users (name, name_key, email, password_hash, status, lang, created_at, verified_at) VALUES (?, ?, ?, ?, 'active', ?, ?, ?)",
                    [$name, PlayerName::key($name), $invite['email'], $hash, Lang::current(), Db::time(), Db::time()]);
                $id = Db::lastId();
                Db::run("UPDATE invites SET email = NULL, message = '', user_id = ?, accepted_at = ? WHERE id = ?", [$id, Db::time(), $invite['id']]);
                return $id;
            });
        } catch (PDOException $e) {
            if (Db::isDuplicate($e)) {
                return t('„{name}“ wurde gerade eben vergeben. Bitte wähle einen anderen Spielnamen.', ['name' => $name]);
            }
            throw $e;
        }
        if ($id !== null && $newsletter) {
            Newsletter::subscribe($id, 'Registrierung über Einladungslink');
        }
        return $id;
    }

    // Für das Protokoll der Verwaltung: Es bleibt ein Jahr, die Adresse soll dort nicht stehen
    public static function mask(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2) + [1 => ''];
        return iconv_substr($local, 0, 1, 'UTF-8') . '…@' . $domain;
    }
}
