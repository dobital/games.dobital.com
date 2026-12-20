<?php
declare(strict_types=1);

namespace Portal;

use PDOException;

// Konten: Registrierung mit bestätigter E-Mail-Adresse, Anmeldung, Passwort, Adresse, Löschen.
// Nach außen verrät keine Meldung, ob es zu einer E-Mail-Adresse ein Konto gibt.
final class Users
{
    public const CONFIRM_HOURS = 48;
    private const RESET_MINUTES = 60;
    private const NAME_HOLD = 90 * 86400; // Name eines gelöschten Kontos bleibt so lange gesperrt

    public static function normalizeEmail(string $email): ?string
    {
        $email = strtolower(trim($email));
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
    }

    public static function byEmail(string $email): ?array
    {
        return Db::one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function byId(int $id): ?array
    {
        return Db::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function isAdminAddress(string $email): bool
    {
        return in_array($email, array_map('strtolower', (array) Config::get('admin_emails')), true);
    }

    // ---- Registrierung ----

    // Legt ein unbestätigtes Konto an und verschickt den Bestätigungslink. Name, E-Mail und Passwort sind
    // schon geprüft. Liefert einen Fehlertext, falls der Name in diesem Moment vergeben wurde.
    public static function register(string $name, string $email, string $password, bool $newsletter): ?string
    {
        $hash = Password::hash($password);
        $existing = self::byEmail($email);
        if ($existing && $existing['status'] !== 'pending') {
            // Wer die Adresse schon nutzt, erfährt es per E-Mail. Der Name wird trotzdem kurz belegt,
            // sonst ließe sich an einem frei gebliebenen Namen ablesen, dass es das Konto schon gibt.
            PlayerName::hold($name, self::CONFIRM_HOURS * 3600);
            Lang::with($existing['lang'], fn () => MailQueue::push($email, t('Du hast schon ein Konto'), [
                t('Hallo {name},', ['name' => $existing['name']]),
                t('gerade wollte sich jemand mit deiner E-Mail-Adresse bei Dobital Games registrieren. Du hast aber schon ein Konto, es wurde nichts geändert.'),
                t('Warst du das selbst? Dann melde dich einfach an. Falls du dein Passwort nicht mehr weißt, kannst du dort ein neues setzen.'),
                ['button' => t('Zur Anmeldung'), 'url' => Config::url('/anmelden')],
            ]));
            return null;
        }
        try {
            $id = Db::tx(function () use ($existing, $name, $email, $hash, $newsletter): int {
                if ($existing) {
                    Db::run("DELETE FROM users WHERE id = ? AND status = 'pending'", [$existing['id']]);
                }
                Db::run('INSERT INTO users (name, name_key, email, password_hash, newsletter, lang, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$name, PlayerName::key($name), $email, $hash, $newsletter, Lang::current(), Db::time()]);
                return Db::lastId();
            });
        } catch (PDOException $e) {
            if (Db::isDuplicate($e)) {
                return t('„{name}“ wurde gerade eben vergeben. Bitte wähle einen anderen Spielnamen.', ['name' => $name]);
            }
            throw $e;
        }
        self::sendConfirm($id, $name, $email);
        return null;
    }

    public static function sendConfirm(int $id, string $name, string $email): void
    {
        $token = Token::create($id, 'confirm', self::CONFIRM_HOURS * 3600);
        MailQueue::push($email, t('Bestätige deine E-Mail-Adresse'), [
            t('Hallo {name},', ['name' => $name]),
            t('du hast dich bei Dobital Games registriert. Mit diesem Link und deinem Passwort schaltest du das Konto frei:'),
            ['button' => t('Konto freischalten'), 'url' => Config::url('/bestaetigen?token=' . $token)],
            t('Der Link gilt {hours} Stunden. Danach löschen wir die Angaben wieder.', ['hours' => self::CONFIRM_HOURS]),
            t('Du hast dich nicht registriert? Dann brauchst du nichts zu tun. Ohne Bestätigung wird kein Konto angelegt, und du bekommst keine weiteren E-Mails.'),
        ]);
    }

    // Schaltet das Konto frei. Das Passwort wird verlangt, damit niemand mit einer fremden Adresse ein Konto
    // vorbereitet, das der Inhaber der Adresse dann nur noch bestätigt.
    public static function confirm(array $user, string $token, bool $newsletter): bool
    {
        return Db::tx(function () use ($user, $token, $newsletter): bool {
            if (!Token::consume($token, 'confirm')) {
                return false;
            }
            Db::run("UPDATE users SET status = 'active', verified_at = ?, newsletter = 0 WHERE id = ? AND status = 'pending'", [Db::time(), $user['id']]);
            if ($newsletter) {
                Newsletter::subscribe((int) $user['id'], 'Registrierung, bestätigt per E-Mail-Link');
            }
            return true;
        });
    }

    // ---- Anmeldung ----

    // Liefert das Konto oder null. Begrenzt Versuche je Gerät und Konto, je Netz und je Konto insgesamt.
    public static function authenticate(string $email, string $password): ?array
    {
        $ip = Http::ipHash();
        $limits = [["login:$email:$ip", 8, 900], ["login-ip:$ip", 40, 900], ["login-acc:$email", 60, 3600]];
        foreach ($limits as [$key, $max, $seconds]) {
            if (RateLimit::exceeded($key, $max, $seconds)) {
                throw new HttpError(429, t('Zu viele Anmeldeversuche. Bitte warte 15 Minuten oder setze dein Passwort neu.'));
            }
        }
        $user = self::byEmail($email);
        if (!Password::verify($password, $user['password_hash'] ?? null)) {
            foreach ($limits as [$key]) {
                RateLimit::hit($key);
            }
            return null;
        }
        if (Password::needsRehash($user['password_hash'])) {
            Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [Password::hash($password), $user['id']]);
        }
        return $user;
    }

    // Passwort des angemeldeten Kontos vor heiklen Änderungen erneut prüfen
    public static function checkPassword(array $user, string $password): bool
    {
        $key = 'sudo:' . $user['id'];
        if (RateLimit::exceeded($key, 8, 900)) {
            throw new HttpError(429, t('Zu viele Versuche mit falschem Passwort. Bitte warte 15 Minuten.'));
        }
        if (Password::verify($password, $user['password_hash'])) {
            return true;
        }
        RateLimit::hit($key);
        return false;
    }

    // ---- Passwort ----

    public static function requestReset(string $email): void
    {
        $user = self::byEmail($email);
        if (!$user || $user['status'] === 'blocked') {
            return;
        }
        if ($user['status'] === 'pending') {
            self::sendConfirm((int) $user['id'], $user['name'], $email);
            return;
        }
        $token = Token::create((int) $user['id'], 'reset', self::RESET_MINUTES * 60);
        MailQueue::push($email, t('Neues Passwort setzen'), [
            t('Hallo {name},', ['name' => $user['name']]),
            t('hier kannst du ein neues Passwort für Dobital Games setzen:'),
            ['button' => t('Neues Passwort setzen'), 'url' => Config::url('/passwort-neu?token=' . $token)],
            t('Der Link gilt {minutes} Minuten und nur einmal. Hast du das nicht angefordert, kannst du diese E-Mail ignorieren. Dein Passwort bleibt dann, wie es ist.', ['minutes' => self::RESET_MINUTES]),
        ]);
    }

    public static function setPassword(array $user, string $password): void
    {
        Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [Password::hash($password), $user['id']]);
        Token::clear((int) $user['id'], 'reset');
        Token::clear((int) $user['id'], 'mfa');
        self::notice($user, t('Dein Passwort wurde geändert'), t('das Passwort deines Kontos bei Dobital Games wurde gerade geändert. Alle anderen Geräte wurden abgemeldet.'));
    }

    // Sicherheitshinweis an die Adresse des Kontos
    public static function notice(array $user, string $subject, string $text): void
    {
        MailQueue::push($user['email'], $subject, [
            t('Hallo {name},', ['name' => $user['name']]),
            $text,
            t('Warst du das nicht? Dann setze sofort ein neues Passwort und schreib uns: {email}', ['email' => Config::get('mail.reply_to', Config::get('mail.from'))]),
            ['button' => t('Neues Passwort setzen'), 'url' => Config::url('/passwort-vergessen')],
        ]);
    }

    // ---- E-Mail-Adresse ändern: Link an die neue, Hinweis an die alte Adresse ----

    public static function requestEmailChange(array $user, string $email): void
    {
        if (self::byEmail($email)) {
            MailQueue::push($email, t('Diese Adresse hat schon ein Konto'), [
                t('Hallo,'),
                t('jemand wollte diese E-Mail-Adresse für ein anderes Konto bei Dobital Games verwenden. Sie gehört aber schon zu einem Konto, es wurde nichts geändert.'),
            ]);
            return;
        }
        $token = Token::create((int) $user['id'], 'email', 24 * 3600, $email);
        MailQueue::push($email, t('Bestätige deine neue E-Mail-Adresse'), [
            t('Hallo {name},', ['name' => $user['name']]),
            t('du möchtest diese Adresse für dein Konto bei Dobital Games verwenden. Bestätige das hier:'),
            ['button' => t('Neue Adresse bestätigen'), 'url' => Config::url('/email-bestaetigen?token=' . $token)],
            t('Der Link gilt 24 Stunden. Bis dahin gilt weiter deine alte Adresse.'),
        ]);
        self::notice($user, t('Änderung deiner E-Mail-Adresse'), t('für dein Konto bei Dobital Games wurde eine neue E-Mail-Adresse angefordert. Sie gilt erst, wenn sie bestätigt ist.'));
    }

    public static function confirmEmailChange(array $user, string $token): bool
    {
        try {
            return Db::tx(function () use ($user, $token): bool {
                if (!Token::consume($token, 'email')) {
                    return false;
                }
                Db::run("UPDATE users SET email = ? WHERE id = ? AND status = 'active'", [$user['token_data'], $user['id']]);
                Token::clear((int) $user['id'], 'reset');
                return true;
            });
        } catch (PDOException $e) {
            if (Db::isDuplicate($e)) {
                return false;
            }
            throw $e;
        }
    }

    // ---- Löschen und Auskunft ----

    // Entfernt das Konto samt Highscores, Speicherpunkten und Einwilligungen (Fremdschlüssel mit CASCADE)
    public static function delete(array $user): void
    {
        Db::tx(function () use ($user): void {
            PlayerName::hold($user['name'], self::NAME_HOLD);
            Db::run('DELETE FROM mail_queue WHERE user_id = ?', [$user['id']]);
            Db::run('DELETE FROM users WHERE id = ?', [$user['id']]);
        });
        MailQueue::push($user['email'], t('Dein Konto wurde gelöscht'), [
            t('Hallo {name},', ['name' => $user['name']]),
            t('dein Konto bei Dobital Games und alle zugehörigen Daten sind gelöscht: Highscores, Speicherpunkte und Newsletter-Anmeldung. Danke fürs Mitspielen!'),
        ]);
    }

    // Alle gespeicherten Daten zum Konto (Art. 15 und 20 DSGVO), ohne Passwort-Hash und Schlüssel
    public static function export(array $user): array
    {
        $id = [$user['id']];
        return [
            'konto' => [
                'spielname' => $user['name'],
                'email' => $user['email'],
                'registriert' => $user['created_at'],
                'bestaetigt' => $user['verified_at'],
                'letzte_anmeldung' => $user['last_login_at'],
                'newsletter' => (bool) $user['newsletter'],
                'zwei_faktor' => $user['totp_secret'] !== null,
                'sprache' => $user['lang'],
            ],
            'einwilligungen' => Db::all('SELECT type, granted, wording, source, created_at FROM consents WHERE user_id = ? ORDER BY id', $id),
            'highscores' => Db::all('SELECT game, score, level, victory, continues, created_at FROM scores WHERE user_id = ? ORDER BY id', $id),
            'speicherpunkte' => Db::all('SELECT game, slot, level, score, state, created_at FROM saves WHERE user_id = ? ORDER BY game, slot', $id),
            'anmeldungen' => Db::all('SELECT user_agent, created_at, last_seen_at FROM sessions WHERE user_id = ? ORDER BY created_at', $id),
        ];
    }
}
