<?php
declare(strict_types=1);

namespace Portal;

use PDOException;

// Accounts: registration with a confirmed email address, login, password, address, deletion.
// No message tells outsiders whether an account exists for an email address.
final class Users
{
    public const CONFIRM_HOURS = 48;
    private const RESET_MINUTES = 60;
    private const NAME_HOLD = 90 * 86400; // a deleted account's name stays blocked this long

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

    public const ROLES = ['player', 'test-player', 'admin'];

    // The role set in the admin area. An address from admin_emails is always admin: that is how the first
    // admin gets in, and whoever runs the server cannot lock themselves out.
    public static function role(array $user): string
    {
        return self::isAdminAddress($user['email']) ? 'admin' : $user['role'];
    }

    // Test players and admins also see games that are not published yet
    public static function isTester(array $user): bool
    {
        return in_array(self::role($user), ['test-player', 'admin'], true);
    }

    // ---- Registration ----

    // Creates an unconfirmed account and sends the confirmation link. Name, email and password are
    // already checked. Returns an error text if the name was taken at this very moment.
    public static function register(string $name, string $email, string $password, bool $newsletter): ?string
    {
        $hash = Password::hash($password);
        $existing = self::byEmail($email);
        if ($existing && $existing['status'] !== 'pending') {
            // Whoever already uses the address learns about it by email. The name is still reserved briefly,
            // otherwise a name that stayed free would reveal that the account already exists.
            PlayerName::hold($name, self::CONFIRM_HOURS * 3600);
            Lang::with($existing['lang'], fn () => MailQueue::push($email, t('Du hast schon ein Konto'), [
                t('Hallo {name},', ['name' => $existing['name']]),
                t('gerade wollte sich jemand mit deiner E-Mail-Adresse bei Dobital Games registrieren. Du hast aber schon ein Konto, es wurde nichts geändert.'),
                t('Warst du das selbst? Dann melde dich einfach an. Falls du dein Passwort nicht mehr weißt, kannst du dort ein neues setzen.'),
                ['button' => t('Zur Anmeldung'), 'url' => Config::url('/login')],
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
            ['button' => t('Konto freischalten'), 'url' => Config::url('/confirm?token=' . $token)],
            t('Der Link gilt {hours} Stunden. Danach löschen wir die Angaben wieder.', ['hours' => self::CONFIRM_HOURS]),
            t('Du hast dich nicht registriert? Dann brauchst du nichts zu tun. Ohne Bestätigung wird kein Konto angelegt, und du bekommst keine weiteren E-Mails.'),
        ]);
    }

    // Activates the account. The password is required so nobody can prepare an account with someone else's
    // address that the owner of the address then merely confirms.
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

    // ---- Login ----

    // Returns the account or null. Limits attempts per device and account, per network and per account overall.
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

    // Check the logged-in account's password again before sensitive changes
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

    // ---- Password ----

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
            ['button' => t('Neues Passwort setzen'), 'url' => Config::url('/reset-password?token=' . $token)],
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

    // Security notice to the account's address
    public static function notice(array $user, string $subject, string $text): void
    {
        MailQueue::push($user['email'], $subject, [
            t('Hallo {name},', ['name' => $user['name']]),
            $text,
            t('Warst du das nicht? Dann setze sofort ein neues Passwort und schreib uns: {email}', ['email' => Config::get('mail.reply_to', Config::get('mail.from'))]),
            ['button' => t('Neues Passwort setzen'), 'url' => Config::url('/forgot-password')],
        ]);
    }

    // ---- Change email address: link to the new address, notice to the old one ----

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
            ['button' => t('Neue Adresse bestätigen'), 'url' => Config::url('/confirm-email?token=' . $token)],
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

    // ---- Deletion and data access ----

    // Removes the account with high scores, save points and consents (foreign keys with CASCADE)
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

    // All stored data of the account (Art. 15 and 20 GDPR), without password hash and secrets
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
                'rolle' => self::role($user),
            ],
            'einwilligungen' => Db::all('SELECT type, granted, wording, source, created_at FROM consents WHERE user_id = ? ORDER BY id', $id),
            'highscores' => Db::all('SELECT game, score, level, victory, continues, first_level, created_at FROM scores WHERE user_id = ? ORDER BY id', $id),
            'geschaffte_level' => Db::all('SELECT game, level_done, updated_at FROM progress WHERE user_id = ? ORDER BY game', $id),
            'speicherpunkte' => Db::all('SELECT game, slot, level, score, state, created_at FROM saves WHERE user_id = ? ORDER BY game, slot', $id),
            'anmeldungen' => Db::all('SELECT user_agent, created_at, last_seen_at FROM sessions WHERE user_id = ? ORDER BY created_at', $id),
        ];
    }
}
