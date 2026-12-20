<?php
// Einziger Einstiegspunkt des Portals: ordnet jede Adresse einer Funktion zu.
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Portal\{Cleanup, Csrf, GameApi, Http, HttpError, MailQueue, Response};
use Portal\Controllers\{Account, Admin, Auth, Site};

$routes = [
    'GET /' => [Site::class, 'home'],
    'GET /spiele/{slug}' => [Site::class, 'game'],
    'GET /datenschutz' => [Site::class, 'privacy'],
    'GET /newsletter/abmelden' => [Site::class, 'unsubscribeForm'],
    'POST /newsletter/abmelden' => [Site::class, 'unsubscribe'],
    'GET /cron/{slug}' => [Site::class, 'cron'],
    'GET /sprache/{slug}' => [Site::class, 'language'],

    'GET /registrieren' => [Auth::class, 'registerForm'],
    'POST /registrieren' => [Auth::class, 'register'],
    'GET /name-frei' => [Auth::class, 'nameCheck'],
    'GET /bestaetigen' => [Auth::class, 'confirmForm'],
    'POST /bestaetigen' => [Auth::class, 'confirm'],
    'GET /anmelden' => [Auth::class, 'loginForm'],
    'POST /anmelden' => [Auth::class, 'login'],
    'POST /anmelden/code' => [Auth::class, 'mfa'],
    'POST /abmelden' => [Auth::class, 'logout'],
    'GET /passwort-vergessen' => [Auth::class, 'forgotForm'],
    'POST /passwort-vergessen' => [Auth::class, 'forgot'],
    'GET /passwort-neu' => [Auth::class, 'resetForm'],
    'POST /passwort-neu' => [Auth::class, 'reset'],
    'GET /email-bestaetigen' => [Auth::class, 'emailForm'],
    'POST /email-bestaetigen' => [Auth::class, 'email'],

    'GET /konto' => [Account::class, 'show'],
    'POST /konto/passwort' => [Account::class, 'password'],
    'POST /konto/email' => [Account::class, 'email'],
    'POST /konto/newsletter' => [Account::class, 'newsletter'],
    'POST /konto/geraete' => [Account::class, 'logoutDevice'],
    'POST /konto/speicherpunkt' => [Account::class, 'deleteSave'],
    'GET /konto/daten' => [Account::class, 'export'],
    'POST /konto/loeschen' => [Account::class, 'delete'],
    'POST /konto/zwei-faktor' => [Account::class, 'totpStart'],
    'POST /konto/zwei-faktor/ein' => [Account::class, 'totpEnable'],
    'POST /konto/zwei-faktor/aus' => [Account::class, 'totpDisable'],

    'GET /admin' => [Admin::class, 'overview'],
    'GET /admin/spieler' => [Admin::class, 'players'],
    'POST /admin/spieler/{id}' => [Admin::class, 'playerAction'],
    'GET /admin/highscores' => [Admin::class, 'scores'],
    'POST /admin/highscores/{id}' => [Admin::class, 'deleteScore'],
    'GET /admin/einladungen' => [Admin::class, 'invites'],
    'POST /admin/einladungen' => [Admin::class, 'inviteAction'],
    'POST /admin/einladungen/{id}' => [Admin::class, 'inviteItemAction'],
    'GET /admin/newsletter' => [Admin::class, 'newsletters'],
    'GET /admin/newsletter/neu' => [Admin::class, 'newsletterForm'],
    'POST /admin/newsletter/neu' => [Admin::class, 'newsletterAction'],
    'GET /admin/newsletter/{id}' => [Admin::class, 'newsletterForm'],
    'POST /admin/newsletter/{id}' => [Admin::class, 'newsletterAction'],
];
// Jeder andere POST braucht ein gültiges Formular-Token
$withoutCsrf = ['POST /newsletter/abmelden'];

function dispatch(array $routes, array $withoutCsrf): Response
{
    $method = Http::method() === 'HEAD' ? 'GET' : Http::method();
    $path = Http::path();
    if (preg_match('#^/play/([a-z0-9-]+)/api/([a-z]+)\.php$#', $path, $m)) {
        return GameApi::handle($m[1], $m[2]);
    }
    $known = false;
    foreach ($routes as $route => $handler) {
        [$verb, $pattern] = explode(' ', $route);
        $regex = '#^' . strtr($pattern, ['{slug}' => '([A-Za-z0-9-]+)', '{id}' => '([0-9]+)']) . '$#';
        if (!preg_match($regex, $path, $m)) {
            continue;
        }
        $known = true;
        if ($verb === $method) {
            if ($method === 'POST' && !in_array($route, $withoutCsrf, true)) {
                Csrf::check();
            }
            return $handler(...array_slice($m, 1));
        }
    }
    throw new HttpError($known ? 405 : 404);
}

ob_start();
try {
    $response = dispatch($routes, $withoutCsrf);
} catch (HttpError $e) {
    $api = str_starts_with(Http::path(), '/play/');
    if ($api) {
        $response = Response::json(['ok' => false, 'error' => 'error'], $e->status);
    } elseif ($e->status === 401) {
        $response = Response::redirect('/anmelden?next=' . rawurlencode(Http::method() === 'GET' ? Http::path() : '/konto'));
    } else {
        [$title, $text] = match ($e->status) {
            404 => [t('Nicht gefunden'), t('Diese Seite gibt es nicht (mehr).')],
            429 => [t('Kurz durchatmen'), $e->getMessage()],
            default => [t('Das hat nicht geklappt'), $e->getMessage() ?: t('Diese Anfrage war nicht möglich.')],
        };
        $response = Response::message($title, $text, [t('Zur Startseite'), '/'], $e->status);
    }
} catch (Throwable $e) {
    // Details gehören ins Protokoll, nicht auf die Seite
    error_log('Portal: ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $response = str_starts_with(Http::path(), '/play/')
        ? new Response('{"ok":false,"error":"server"}', 500, ['Content-Type' => 'application/json; charset=utf-8'])
        : new Response('<!doctype html><html lang="' . Portal\Lang::current() . '"><meta charset="utf-8"><title>' . e(t('Fehler')) . '</title><h1>' . e(t('Hier klemmt gerade etwas')) . '</h1><p>' . e(t('Bitte versuche es in ein paar Minuten noch einmal.')) . '</p></html>', 500);
}
ob_end_clean();
$response->send();

// Antwort ist fertig: E-Mails verschicken, ohne dass jemand darauf wartet
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
} elseif (function_exists('litespeed_finish_request')) {
    litespeed_finish_request();
}
try {
    MailQueue::flush();
    Cleanup::occasionally();
} catch (Throwable $e) {
    error_log('Portal (nach der Antwort): ' . $e->getMessage());
}
