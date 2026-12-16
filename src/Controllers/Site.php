<?php
declare(strict_types=1);

namespace Portal\Controllers;

use Portal\{Config, Cron, Games, Http, HttpError, Newsletter, Response, Scores, Session};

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
        return Response::view('privacy', ['title' => 'Datenschutz']);
    }

    public static function unsubscribeForm(): Response
    {
        $user = Newsletter::checkUnsubscribe(Http::query('u'), Http::query('t'));
        if (!$user) {
            return Response::message('Link ungültig', 'Melde dich an und schalte den Newsletter in deinem Konto aus.', ['Zum Konto', '/konto'], 404);
        }
        return Response::view('unsubscribe', ['title' => 'Newsletter abbestellen', 'u' => Http::query('u'), 't' => Http::query('t')]);
    }

    // Ohne Formular-Token, weil auch Mailprogramme diesen Aufruf machen (RFC 8058); die Signatur im Link genügt
    public static function unsubscribe(): Response
    {
        $user = Newsletter::checkUnsubscribe(Http::query('u'), Http::query('t'));
        if (!$user) {
            throw new HttpError(404);
        }
        Newsletter::unsubscribe((int) $user['id'], 'Abmeldelink');
        return Response::message('Newsletter abbestellt', 'Du bekommst keinen Newsletter mehr. Dein Konto bleibt bestehen.', ['Zu den Spielen', '/']);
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
