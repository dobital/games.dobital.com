<?php
declare(strict_types=1);

namespace Portal\Controllers;

use Portal\{Config, Http, HttpError, Invites, Lang, Password, PlayerName, RateLimit, Response, Session, Token, Totp, Users};

// Registrieren, bestätigen, anmelden, Passwort vergessen
final class Auth
{
    private const MFA_SECONDS = 600;

    public static function registerForm(array $errors = [], array $old = []): Response
    {
        if (Session::user()) {
            return Response::redirect('/konto');
        }
        $token = Http::method() === 'POST' ? Http::post('einladung') : Http::query('einladung');
        $invite = $token !== '' ? Invites::find($token) : null;
        if ($token !== '' && !$invite) {
            return Response::message(t('Einladung nicht mehr gültig'),
                t('Die Einladung ist abgelaufen oder wurde schon angenommen. Hast du dein Konto schon angelegt, melde dich einfach an.'),
                [t('Zur Anmeldung'), '/anmelden'], 410);
        }
        if (!$invite && !Invites::open()) {
            return Response::message(t('Nur mit Einladung'), t('Neue Konten gibt es gerade nur mit Einladung. Spielen kannst du trotzdem, auch ohne Konto.'), [t('Zu den Spielen'), '/'], 403);
        }
        // Wer noch keine Sprache gewählt hat, sieht die Seite in der Sprache der Einladung
        if ($invite && !isset(Lang::NAMES[Http::cookie('lang')])) {
            Lang::use($invite['lang']);
        }
        return Response::view('register', ['title' => t('Registrieren'), 'errors' => $errors, 'old' => $old, 'invite' => $invite, 'token' => $invite ? $token : ''], $errors ? 422 : 200);
    }

    public static function register(): Response
    {
        $ip = Http::ipHash();
        $name = Http::post('name');
        $password = Http::post('password');
        $email = Users::normalizeEmail(Http::post('email'));
        $newsletter = Http::post('newsletter') === '1';
        $sent = Response::view('check-mail', ['title' => t('E-Mail bestätigen'), 'email' => $email ?? '']);

        // Für Menschen unsichtbares Feld: Füllt es ein Bot aus, sieht er dieselbe Antwort, es passiert aber nichts
        if (Http::post('website') !== '') {
            return $sent;
        }
        if (Http::post('einladung') !== '') {
            return self::registerInvited(Http::post('einladung'), $name, $password, $newsletter);
        }
        if (!Invites::open()) {
            return self::registerForm();
        }
        $errors = array_filter([
            'name' => PlayerName::problem($name),
            'email' => $email === null ? t('Bitte gib eine gültige E-Mail-Adresse ein.') : null,
            'password' => Password::problem($password, [$name, (string) $email]),
        ]);
        $old = ['name' => $name, 'email' => Http::post('email'), 'newsletter' => $newsletter];
        if ($errors) {
            return self::registerForm($errors, $old);
        }
        RateLimit::guard("register-ip:$ip", 6, 3600);
        RateLimit::guard("register-mail:$email", 3, 3600);
        $problem = Users::register((string) PlayerName::clean($name), $email, $password, $newsletter);
        return $problem ? self::registerForm(['name' => $problem], $old) : $sent;
    }

    // Über den Link aus einer Einladung: Die Adresse steht fest, das Konto ist sofort freigeschaltet
    private static function registerInvited(string $token, string $name, string $password, bool $newsletter): Response
    {
        $invite = Invites::find($token);
        if (!$invite) {
            return self::registerForm();
        }
        if (!isset(Lang::NAMES[Http::cookie('lang')])) {
            Lang::use($invite['lang']);
        }
        $errors = array_filter([
            'name' => PlayerName::problem($name),
            'password' => Password::problem($password, [$name, $invite['email']]),
        ]);
        $old = ['name' => $name, 'newsletter' => $newsletter];
        if ($errors) {
            return self::registerForm($errors, $old);
        }
        RateLimit::guard('register-ip:' . Http::ipHash(), 6, 3600);
        $result = Invites::accept($token, (string) PlayerName::clean($name), $password, $newsletter);
        if (is_string($result)) {
            return self::registerForm(['name' => $result], $old);
        }
        if ($result === null) {
            return self::registerForm();
        }
        Session::start($result, false, false);
        return Response::redirect('/konto?m=willkommen');
    }

    // Für die Anzeige beim Tippen
    public static function nameCheck(): Response
    {
        $key = 'name-check:' . Http::ipHash();
        if (RateLimit::exceeded($key, 120, 600)) {
            return Response::json(['ok' => false], 429);
        }
        RateLimit::hit($key);
        $problem = PlayerName::problem(Http::query('name'));
        return Response::json(['ok' => true, 'free' => $problem === null, 'message' => $problem ?? t('Dieser Spielname ist frei.')]);
    }

    // Der Link allein ändert nichts: Virenscanner und Mailprogramme rufen Links vorab auf
    public static function confirmForm(?string $error = null): Response
    {
        $token = Http::method() === 'POST' ? Http::post('token') : Http::query('token');
        $user = Token::find($token, 'confirm');
        if (!$user) {
            return Response::message(t('Link nicht mehr gültig'),
                t('Vielleicht ist dein Konto schon freigeschaltet, dann kannst du dich anmelden. Ist der Link älter als {hours} Stunden, registriere dich bitte noch einmal.', ['hours' => Users::CONFIRM_HOURS]),
                [t('Zur Anmeldung'), '/anmelden'], 410);
        }
        return Response::view('confirm', ['title' => t('Konto freischalten'), 'user' => $user, 'token' => $token, 'error' => $error], $error ? 422 : 200);
    }

    public static function confirm(): Response
    {
        $token = Http::post('token');
        $user = Token::find($token, 'confirm');
        if (!$user) {
            return self::confirmForm();
        }
        if (!Users::checkPassword($user, Http::post('password'))) {
            return self::confirmForm(t('Das ist nicht das Passwort, das bei der Registrierung gewählt wurde. Passt es nicht mehr, registriere dich einfach neu.'));
        }
        if (!Users::confirm($user, $token, Http::post('newsletter') === '1')) {
            return self::confirmForm();
        }
        Session::start((int) $user['id'], false, false);
        return Response::redirect('/konto?m=willkommen');
    }

    public static function loginForm(?string $error = null, string $email = '', int $status = 422): Response
    {
        if (Session::user()) {
            return Response::redirect('/konto');
        }
        return Response::view('login', ['title' => t('Anmelden'), 'error' => $error, 'email' => $email, 'next' => self::next()], $error ? $status : 200);
    }

    public static function login(): Response
    {
        $input = Http::post('email');
        $remember = Http::post('remember') === '1';
        try {
            $email = Users::normalizeEmail($input);
            $user = Users::authenticate($email ?? '', Http::post('password'));
        } catch (HttpError $e) {
            return self::loginForm($e->getMessage(), $input, $e->status);
        }
        if (!$user) {
            return self::loginForm(t('E-Mail-Adresse oder Passwort stimmt nicht.'), $input);
        }
        if ($user['status'] === 'blocked') {
            return self::loginForm(t('Dieses Konto ist gesperrt. Bei Fragen schreib uns: {email}', ['email' => Config::get('mail.reply_to')]), $input, 403);
        }
        if ($user['status'] === 'pending') {
            if (!RateLimit::exceeded("register-mail:$email", 3, 3600)) {
                RateLimit::hit("register-mail:$email");
                Users::sendConfirm((int) $user['id'], $user['name'], $email);
            }
            return Response::view('check-mail', ['title' => t('E-Mail bestätigen'), 'email' => $email]);
        }
        if ($user['totp_secret'] !== null) {
            $token = Token::create((int) $user['id'], 'mfa', self::MFA_SECONDS, $remember ? 'remember' : null);
            Http::setCookie('mfa', $token, time() + self::MFA_SECONDS);
            return self::mfaForm();
        }
        Session::start((int) $user['id'], $remember, false);
        return Response::redirect(self::next());
    }

    private static function mfaForm(?string $error = null): Response
    {
        return Response::view('mfa', ['title' => t('Code eingeben'), 'error' => $error, 'next' => self::next()], $error ? 422 : 200);
    }

    public static function mfa(): Response
    {
        $token = Http::cookie('mfa');
        $user = Token::find($token, 'mfa');
        if (!$user || $user['status'] !== 'active') {
            return self::loginForm(t('Das hat zu lange gedauert. Bitte melde dich noch einmal an.'));
        }
        RateLimit::guard('mfa:' . $user['id'], 8, 900);
        if (!Totp::verifyUser($user, Http::post('code'))) {
            return self::mfaForm(t('Der Code stimmt nicht oder wurde schon benutzt. Warte auf den nächsten.'));
        }
        if (!Token::consume($token, 'mfa')) {
            return self::loginForm(t('Bitte melde dich noch einmal an.'));
        }
        RateLimit::clear('mfa:' . $user['id']);
        Http::setCookie('mfa', '', 1);
        Session::start((int) $user['id'], $user['token_data'] === 'remember', true);
        return Response::redirect(self::next());
    }

    public static function logout(): Response
    {
        Session::destroy();
        return Response::redirect('/');
    }

    public static function forgotForm(): Response
    {
        return Response::view('forgot', ['title' => t('Passwort vergessen')]);
    }

    public static function forgot(): Response
    {
        $email = Users::normalizeEmail(Http::post('email'));
        RateLimit::guard('reset-ip:' . Http::ipHash(), 10, 3600);
        if ($email !== null && !RateLimit::exceeded("reset-mail:$email", 3, 3600)) {
            RateLimit::hit("reset-mail:$email");
            Users::requestReset($email);
        }
        return Response::message(t('Schau in dein Postfach'), t('Gibt es zu dieser Adresse ein Konto, ist der Link für ein neues Passwort unterwegs. Er gilt eine Stunde.'), [t('Zur Anmeldung'), '/anmelden']);
    }

    public static function resetForm(?string $error = null): Response
    {
        $token = Http::method() === 'POST' ? Http::post('token') : Http::query('token');
        $user = Token::find($token, 'reset');
        if (!$user || $user['status'] !== 'active') {
            return Response::message(t('Link nicht mehr gültig'), t('Der Link ist abgelaufen oder wurde schon benutzt. Fordere einfach einen neuen an.'), [t('Neuen Link anfordern'), '/passwort-vergessen'], 410);
        }
        return Response::view('reset', ['title' => t('Neues Passwort'), 'token' => $token, 'user' => $user, 'error' => $error], $error ? 422 : 200);
    }

    public static function reset(): Response
    {
        $token = Http::post('token');
        $user = Token::find($token, 'reset');
        if (!$user || $user['status'] !== 'active') {
            return self::resetForm();
        }
        if (Http::post('password') !== Http::post('password_repeat')) {
            return self::resetForm(t('Die beiden neuen Passwörter stimmen nicht überein.'));
        }
        if ($problem = Password::problem(Http::post('password'), [$user['name'], $user['email']])) {
            return self::resetForm($problem);
        }
        if (!Token::consume($token, 'reset')) {
            return self::resetForm();
        }
        Users::setPassword($user, Http::post('password'));
        Session::destroyAll((int) $user['id']);
        RateLimit::clear("login-acc:{$user['email']}");
        RateLimit::clear("login:{$user['email']}:" . Http::ipHash());
        return Response::message(t('Passwort geändert'), t('Alle Geräte wurden abgemeldet. Melde dich jetzt mit dem neuen Passwort an.'), [t('Zur Anmeldung'), '/anmelden']);
    }

    public static function emailForm(): Response
    {
        $token = Http::query('token');
        $user = Token::find($token, 'email');
        return $user
            ? Response::view('confirm-email', ['title' => t('Neue E-Mail-Adresse'), 'token' => $token, 'email' => $user['token_data']])
            : self::emailFailed();
    }

    public static function email(): Response
    {
        $token = Http::post('token');
        $user = Token::find($token, 'email');
        if (!$user || !Users::confirmEmailChange($user, $token)) {
            return self::emailFailed();
        }
        return Response::message(t('Adresse geändert'), t('Ab jetzt meldest du dich mit {email} an.', ['email' => $user['token_data']]), [t('Zum Konto'), '/konto']);
    }

    private static function emailFailed(): Response
    {
        return Response::message(t('Link nicht mehr gültig'), t('Deine bisherige Adresse gilt weiter. Du kannst die Änderung im Konto neu anstoßen.'), [t('Zum Konto'), '/konto'], 410);
    }

    // Ziel nach der Anmeldung: nur Pfade dieser Seite
    private static function next(): string
    {
        $next = Http::post('next') ?: Http::query('next');
        return preg_match('#^/(?![/\\\\])[A-Za-z0-9/_-]*$#', $next) ? $next : '/konto';
    }
}
