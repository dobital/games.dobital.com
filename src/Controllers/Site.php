<?php
declare(strict_types=1);

namespace Portal\Controllers;

use Portal\{Config, Cron, Db, Games, Http, HttpError, Lang, Newsletter, Response, Scores, Session};

// Öffentliche Seiten
final class Site
{
    public static function home(): Response
    {
        $games = Games::all();
        $day = [];
        foreach ($games as $slug => $game) {
            $day[$slug] = Scores::day($slug, 3);
        }
        return Response::view('home', ['games' => $games, 'day' => $day, 'user' => Session::user()]);
    }

    public static function game(string $slug): Response
    {
        $game = Games::get($slug);
        return Response::view('game', [
            'title' => $game['title'],
            'game' => $game,
            'user' => Session::user(),
            'day' => Scores::day($slug, 5),
            'top' => Scores::top($slug, 10),
            'continued' => Scores::top($slug, 10, true),
        ]);
    }

    public static function privacy(): Response
    {
        return Response::view('privacy', ['title' => t('Datenschutz')]);
    }

    public static function unsubscribeForm(): Response
    {
        $user = Newsletter::checkUnsubscribe(Http::query('u'), Http::query('t'));
        if (!$user) {
            return Response::message(t('Link ungültig'), t('Melde dich an und schalte den Newsletter in deinem Konto aus.'), [t('Zum Konto'), '/konto'], 404);
        }
        return Response::view('unsubscribe', ['title' => t('Newsletter abbestellen'), 'u' => Http::query('u'), 't' => Http::query('t')]);
    }

    // Ohne Formular-Token, weil auch Mailprogramme diesen Aufruf machen (RFC 8058); die Signatur im Link genügt
    public static function unsubscribe(): Response
    {
        $user = Newsletter::checkUnsubscribe(Http::query('u'), Http::query('t'));
        if (!$user) {
            throw new HttpError(404);
        }
        Newsletter::unsubscribe((int) $user['id'], 'Abmeldelink');
        return Response::message(t('Newsletter abbestellt'), t('Du bekommst keinen Newsletter mehr. Dein Konto bleibt bestehen.'), [t('Zu den Spielen'), '/']);
    }

    // Sprache wählen und auf dieselbe Seite zurück. Angemeldete bekommen E-Mails dann ebenfalls in dieser Sprache.
    public static function language(string $lang): Response
    {
        if (!isset(Lang::NAMES[$lang])) {
            throw new HttpError(404);
        }
        Http::setCookie('lang', $lang, time() + 365 * 86400);
        if ($user = Session::user()) {
            Db::run('UPDATE users SET lang = ? WHERE id = ?', [$lang, $user['id']]);
        }
        return Response::redirect(Lang::safeBack(Http::query('zurueck')));
    }

    public static function cron(string $key): Response
    {
        $expected = (string) Config::get('cron_key');
        if (strlen($expected) < 20 || !hash_equals($expected, $key)) {
            throw new HttpError(404);
        }
        return new Response(Cron::run() . "\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
