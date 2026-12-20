<?php
declare(strict_types=1);

namespace Portal\Controllers;

use Portal\{Crypto, Db, Games, Http, HttpError, Newsletter, Password, RateLimit, Response, Session, Totp, Users};

// Konto-Seite. Heikle Änderungen verlangen das Passwort erneut.
final class Account
{
    private const MESSAGES = [
        'willkommen' => 'Willkommen! Dein Konto ist freigeschaltet.',
        'passwort' => 'Passwort geändert. Alle anderen Geräte wurden abgemeldet.',
        'email' => 'Wir haben dir einen Link an die neue Adresse geschickt. Bis du ihn bestätigst, gilt die alte.',
        'newsletter-an' => 'Du bekommst ab jetzt den Newsletter.',
        'newsletter-aus' => 'Du bekommst keinen Newsletter mehr.',
        'geraet' => 'Das Gerät wurde abgemeldet.',
        'geraete' => 'Alle anderen Geräte wurden abgemeldet.',
        'speicherpunkt' => 'Der Speicherpunkt ist gelöscht.',
        'zwei-faktor-aus' => 'Die Zwei-Faktor-Anmeldung ist ausgeschaltet.',
    ];

    private static function user(): array
    {
        return Session::user() ?? throw new HttpError(401);
    }

    public static function show(?string $section = null, ?string $error = null): Response
    {
        $u = self::user();
        return Response::view('account', [
            'title' => t('Dein Konto'),
            'u' => $u,
            'message' => isset(self::MESSAGES[Http::query('m')]) ? t(self::MESSAGES[Http::query('m')]) : null,
            'section' => $section,
            'error' => $error,
            'best' => Db::all('SELECT game, MAX(score) AS score, MAX(level) AS level, COUNT(*) AS runs FROM scores WHERE user_id = ? GROUP BY game', [$u['id']]),
            'saves' => Db::all('SELECT game, slot, level, score, created_at FROM saves WHERE user_id = ? ORDER BY game, slot', [$u['id']]),
            'sessions' => Db::all('SELECT id_hash, user_agent, created_at, last_seen_at FROM sessions WHERE user_id = ? AND expires_at > ? ORDER BY last_seen_at DESC', [$u['id'], Db::time()]),
            'games' => Games::all(),
        ], $error ? 422 : 200);
    }

    // Verlangt das aktuelle Passwort; liefert bei falschem Passwort die Konto-Seite mit Fehlermeldung
    private static function confirmed(string $section): ?Response
    {
        return Users::checkPassword(self::user(), Http::post('current')) ? null : self::show($section, t('Das aktuelle Passwort stimmt nicht.'));
    }

    public static function password(): Response
    {
        $u = self::user();
        // Zuerst die Wiederholung: Ein Tippfehler soll keinen der begrenzten Versuche fürs aktuelle Passwort kosten
        if (Http::post('password') !== Http::post('password_repeat')) {
            return self::show('passwort', t('Die beiden neuen Passwörter stimmen nicht überein.'));
        }
        if ($fail = self::confirmed('passwort')) {
            return $fail;
        }
        if ($problem = Password::problem(Http::post('password'), [$u['name'], $u['email']])) {
            return self::show('passwort', $problem);
        }
        Users::setPassword($u, Http::post('password'));
        Session::destroyAll((int) $u['id']);
        Session::start((int) $u['id'], (bool) $u['session_remember'], (bool) $u['session_mfa']);
        return Response::redirect('/konto?m=passwort');
    }

    public static function email(): Response
    {
        $u = self::user();
        $email = Users::normalizeEmail(Http::post('email'));
        if ($email === null || $email === $u['email']) {
            return self::show('email', t('Bitte gib eine neue, gültige E-Mail-Adresse ein.'));
        }
        if ($fail = self::confirmed('email')) {
            return $fail;
        }
        RateLimit::guard('email-change:' . $u['id'], 5, 3600);
        Users::requestEmailChange($u, $email);
        return Response::redirect('/konto?m=email');
    }

    public static function newsletter(): Response
    {
        $u = self::user();
        $on = Http::post('newsletter') === '1';
        $on ? Newsletter::subscribe((int) $u['id'], 'Konto-Seite') : Newsletter::unsubscribe((int) $u['id'], 'Konto-Seite');
        return Response::redirect('/konto?m=newsletter-' . ($on ? 'an' : 'aus'));
    }

    public static function logoutDevice(): Response
    {
        $u = self::user();
        if (Http::post('session') === 'others') {
            Session::destroyOthers();
            return Response::redirect('/konto?m=geraete');
        }
        Db::run('DELETE FROM sessions WHERE id_hash = ? AND user_id = ?', [Http::post('session'), $u['id']]);
        return Response::redirect('/konto?m=geraet');
    }

    public static function deleteSave(): Response
    {
        $u = self::user();
        Db::run('DELETE FROM saves WHERE user_id = ? AND game = ? AND slot = ?', [$u['id'], Http::post('game'), (int) Http::post('slot')]);
        return Response::redirect('/konto?m=speicherpunkt');
    }

    public static function export(): Response
    {
        $json = json_encode(Users::export(self::user()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new Response((string) $json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="dobital-games-meine-daten.json"',
        ]);
    }

    public static function delete(): Response
    {
        $u = self::user();
        if ($fail = self::confirmed('loeschen')) {
            return $fail;
        }
        Session::destroy();
        Users::delete($u);
        return Response::message(t('Konto gelöscht'), t('Dein Konto und alle zugehörigen Daten sind entfernt. Spielen kannst du weiterhin ohne Konto.'), [t('Zu den Spielen'), '/']);
    }

    // ---- Zwei-Faktor-Anmeldung ----

    public static function totpStart(): Response
    {
        $u = self::user();
        if ($u['totp_secret'] !== null) {
            return Response::redirect('/konto');
        }
        if ($fail = self::confirmed('zwei-faktor')) {
            return $fail;
        }
        $secret = Totp::newSecret();
        Db::run('UPDATE users SET totp_pending = ? WHERE id = ?', [Crypto::encrypt('totp', $secret), $u['id']]);
        return self::totpForm($secret, $u);
    }

    private static function totpForm(string $secret, array $u, ?string $error = null): Response
    {
        return Response::view('totp', ['title' => t('Zwei-Faktor-Anmeldung'), 'secret' => $secret, 'uri' => Totp::uri($secret, $u['email']), 'error' => $error], $error ? 422 : 200);
    }

    public static function totpEnable(): Response
    {
        $u = self::user();
        $secret = Crypto::decrypt('totp', (string) $u['totp_pending']);
        if ($secret === null || $u['totp_secret'] !== null) {
            return Response::redirect('/konto');
        }
        RateLimit::guard('mfa:' . $u['id'], 8, 900);
        $step = Totp::match($secret, Http::post('code'));
        if ($step === null) {
            return self::totpForm($secret, $u, t('Der Code stimmt nicht. Geht die Uhr deines Handys richtig?'));
        }
        [$plain, $hashes] = Totp::newRecoveryCodes();
        Db::run('UPDATE users SET totp_secret = totp_pending, totp_pending = NULL, totp_last_step = ?, recovery_codes = ? WHERE id = ?', [$step, json_encode($hashes), $u['id']]);
        Session::setMfa();
        Session::destroyOthers();
        Users::notice($u, t('Zwei-Faktor-Anmeldung eingeschaltet'), t('die Zwei-Faktor-Anmeldung für dein Konto bei Dobital Games ist jetzt eingeschaltet.'));
        return Response::view('recovery', ['title' => t('Wiederherstellungscodes'), 'codes' => $plain]);
    }

    public static function totpDisable(): Response
    {
        $u = self::user();
        if ($fail = self::confirmed('zwei-faktor')) {
            return $fail;
        }
        Db::run('UPDATE users SET totp_secret = NULL, totp_pending = NULL, recovery_codes = NULL WHERE id = ?', [$u['id']]);
        Users::notice($u, t('Zwei-Faktor-Anmeldung ausgeschaltet'), t('die Zwei-Faktor-Anmeldung für dein Konto bei Dobital Games wurde gerade ausgeschaltet.'));
        return Response::redirect('/konto?m=zwei-faktor-aus');
    }
}
