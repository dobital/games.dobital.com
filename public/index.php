<?php
// The portal's single entry point: maps every address to a function.
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Portal\{Cleanup, Config, Csrf, GameApi, Http, HttpError, MailQueue, PlayFiles, Response};
use Portal\Controllers\{Account, Admin, Auth, Site};

$routes = [
    'GET /' => [Site::class, 'home'],
    'GET /games/{slug}' => [Site::class, 'game'],
    'GET /privacy' => [Site::class, 'privacy'],
    'GET /newsletter/unsubscribe' => [Site::class, 'unsubscribeForm'],
    'POST /newsletter/unsubscribe' => [Site::class, 'unsubscribe'],
    'GET /cron/{slug}' => [Site::class, 'cron'],
    'GET /language/{slug}' => [Site::class, 'language'],

    'GET /register' => [Auth::class, 'registerForm'],
    'POST /register' => [Auth::class, 'register'],
    'GET /name-check' => [Auth::class, 'nameCheck'],
    'GET /confirm' => [Auth::class, 'confirmForm'],
    'POST /confirm' => [Auth::class, 'confirm'],
    'GET /login' => [Auth::class, 'loginForm'],
    'POST /login' => [Auth::class, 'login'],
    'POST /login/code' => [Auth::class, 'mfa'],
    'POST /logout' => [Auth::class, 'logout'],
    'GET /forgot-password' => [Auth::class, 'forgotForm'],
    'POST /forgot-password' => [Auth::class, 'forgot'],
    'GET /reset-password' => [Auth::class, 'resetForm'],
    'POST /reset-password' => [Auth::class, 'reset'],
    'GET /confirm-email' => [Auth::class, 'emailForm'],
    'POST /confirm-email' => [Auth::class, 'email'],

    'GET /account' => [Account::class, 'show'],
    'POST /account/password' => [Account::class, 'password'],
    'POST /account/email' => [Account::class, 'email'],
    'POST /account/newsletter' => [Account::class, 'newsletter'],
    'POST /account/devices' => [Account::class, 'logoutDevice'],
    'POST /account/delete-save' => [Account::class, 'deleteSave'],
    'GET /account/data' => [Account::class, 'export'],
    'POST /account/delete' => [Account::class, 'delete'],
    'POST /account/two-factor' => [Account::class, 'totpStart'],
    'POST /account/two-factor/enable' => [Account::class, 'totpEnable'],
    'POST /account/two-factor/disable' => [Account::class, 'totpDisable'],

    'GET /admin' => [Admin::class, 'overview'],
    'GET /admin/players' => [Admin::class, 'players'],
    'POST /admin/players/{id}' => [Admin::class, 'playerAction'],
    'GET /admin/games' => [Admin::class, 'games'],
    'POST /admin/games/{slug}' => [Admin::class, 'gameAction'],
    'GET /admin/highscores' => [Admin::class, 'scores'],
    'POST /admin/highscores/{id}' => [Admin::class, 'deleteScore'],
    'GET /admin/invites' => [Admin::class, 'invites'],
    'POST /admin/invites' => [Admin::class, 'inviteAction'],
    'POST /admin/invites/{id}' => [Admin::class, 'inviteItemAction'],
    'GET /admin/newsletter' => [Admin::class, 'newsletters'],
    'GET /admin/newsletter/new' => [Admin::class, 'newsletterForm'],
    'POST /admin/newsletter/new' => [Admin::class, 'newsletterAction'],
    'GET /admin/newsletter/{id}' => [Admin::class, 'newsletterForm'],
    'POST /admin/newsletter/{id}' => [Admin::class, 'newsletterAction'],
];
// Every other POST needs a valid form token
$withoutCsrf = ['POST /newsletter/unsubscribe'];

// Addresses from before the switch to English paths: links in emails already sent and bookmarks keep working.
// More specific paths first; each entry also covers its subpaths.
$legacy = [
    '/spiele' => '/games',
    '/datenschutz' => '/privacy',
    '/newsletter/abmelden' => '/newsletter/unsubscribe',
    '/sprache' => '/language',
    '/registrieren' => '/register',
    '/bestaetigen' => '/confirm',
    '/anmelden' => '/login',
    '/passwort-vergessen' => '/forgot-password',
    '/passwort-neu' => '/reset-password',
    '/email-bestaetigen' => '/confirm-email',
    '/konto/daten' => '/account/data',
    '/konto' => '/account',
    '/admin/spieler' => '/admin/players',
    '/admin/einladungen' => '/admin/invites',
    '/admin/newsletter/neu' => '/admin/newsletter/new',
];
$legacyQuery = ['zurueck' => 'back', 'einladung' => 'invite'];

// GET moves permanently to the new address; anything else (one-click unsubscribe from an older newsletter)
// is answered right away under the new path.
function legacy(array $legacy, array $legacyQuery, string $method, string $path): Response|string
{
    foreach ($legacy as $old => $new) {
        if ($path === $old || str_starts_with($path, "$old/")) {
            $path = $new . substr($path, strlen($old));
            if ($method !== 'GET') {
                return $path;
            }
            $query = [];
            foreach ($_GET as $key => $value) {
                $query[$legacyQuery[$key] ?? $key] = $value;
            }
            $url = $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
            return new Response('', 301, ['Location' => Config::url($url)]);
        }
    }
    return $path;
}

function dispatch(array $routes, array $withoutCsrf, array $legacy, array $legacyQuery): Response
{
    $method = Http::method() === 'HEAD' ? 'GET' : Http::method();
    $path = legacy($legacy, $legacyQuery, $method, Http::path());
    if ($path instanceof Response) {
        return $path;
    }
    if (preg_match('#^/play/([a-z0-9-]+)/api/([a-z]+)\.php$#', $path, $m)) {
        return GameApi::handle($m[1], $m[2]);
    }
    if (preg_match('#^/play/([a-z0-9-]+)(/|$)#', $path, $m)) {
        return PlayFiles::serve($m[1]);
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

// The games' API answers in JSON, even when something goes wrong
$api = (bool) preg_match('#^/play/[^/]+/api/#', Http::path());
ob_start();
try {
    $response = dispatch($routes, $withoutCsrf, $legacy, $legacyQuery);
} catch (HttpError $e) {
    if ($api) {
        $response = Response::json(['ok' => false, 'error' => 'error'], $e->status);
    } elseif ($e->status === 401) {
        $response = Response::redirect('/login?next=' . rawurlencode(Http::method() === 'GET' ? Http::path() : '/account'));
    } else {
        [$title, $text] = match ($e->status) {
            404 => [t('Nicht gefunden'), t('Diese Seite gibt es nicht (mehr).')],
            429 => [t('Kurz durchatmen'), $e->getMessage()],
            default => [t('Das hat nicht geklappt'), $e->getMessage() ?: t('Diese Anfrage war nicht möglich.')],
        };
        $response = Response::message($title, $text, [t('Zur Startseite'), '/'], $e->status);
    }
} catch (Throwable $e) {
    // Details belong in the log, not on the page
    error_log('Portal: ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $response = $api
        ? new Response('{"ok":false,"error":"server"}', 500, ['Content-Type' => 'application/json; charset=utf-8'])
        : new Response('<!doctype html><html lang="' . Portal\Lang::current() . '"><meta charset="utf-8"><title>' . e(t('Fehler')) . '</title><h1>' . e(t('Hier klemmt gerade etwas')) . '</h1><p>' . e(t('Bitte versuche es in ein paar Minuten noch einmal.')) . '</p></html>', 500);
}
ob_end_clean();
$response->send();

// The response is done: send emails without anyone waiting for them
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
