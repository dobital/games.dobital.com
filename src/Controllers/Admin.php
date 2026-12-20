<?php
declare(strict_types=1);

namespace Portal\Controllers;

use Portal\{Db, Games, Http, HttpError, Mailer, Markup, Newsletter, PlayerName, Response, Scores, Session, Users};
use Throwable;

// Verwaltung: nur für Adressen aus admin_emails und nur mit Zwei-Faktor-Anmeldung
final class Admin
{
    private static function guard(): array
    {
        $u = Session::user() ?? throw new HttpError(401);
        if (!Users::isAdminAddress($u['email'])) {
            throw new HttpError(404); // Nicht verraten, dass es hier etwas gibt
        }
        if (!Session::isAdmin()) {
            throw new HttpError(403, t('Die Verwaltung braucht die Zwei-Faktor-Anmeldung. Richte sie in deinem Konto ein und melde dich damit an.'));
        }
        return $u;
    }

    private static function log(array $admin, string $action, string $target): void
    {
        Db::run('INSERT INTO audit_log (actor_id, action, target, created_at) VALUES (?, ?, ?, ?)', [$admin['id'], $action, $target, Db::time()]);
    }

    private static function page(string $view, string $title, array $data = [], int $status = 200): Response
    {
        return Response::view("admin/$view", ['title' => $title, 'notice' => self::NOTICES[Http::query('m')] ?? null] + $data, $status);
    }

    private const NOTICES = [
        'gespeichert' => 'Gespeichert.',
        'test' => 'Testausgabe an deine Adresse geschickt.',
        'testfehler' => 'Der Testversand ist fehlgeschlagen. Der Grund steht im Fehlerprotokoll des Servers.',
        'versand' => 'Der Versand läuft. Die E-Mails gehen in Portionen mit dem nächsten Cron-Lauf raus.',
        'geloescht' => 'Gelöscht.',
        'gesperrt' => 'Konto gesperrt. Highscores sind ausgeblendet, alle Geräte abgemeldet.',
        'entsperrt' => 'Konto entsperrt.',
        'umbenannt' => 'Spielname geändert.',
        'name' => 'Dieser Name geht nicht: Er ist vergeben, gesperrt oder entspricht nicht den Regeln.',
        'selbst' => 'Dein eigenes Konto kannst du hier nicht sperren oder löschen.',
    ];

    public static function overview(): Response
    {
        self::guard();
        $count = fn (string $sql, array $p = []): int => (int) Db::value($sql, $p);
        return self::page('overview', 'Verwaltung', [
            'stats' => [
                'Spieler' => $count("SELECT COUNT(*) FROM users WHERE status = 'active'"),
                'neu in 7 Tagen' => $count("SELECT COUNT(*) FROM users WHERE status = 'active' AND verified_at > ?", [Db::time(-7 * 86400)]),
                'unbestätigt' => $count("SELECT COUNT(*) FROM users WHERE status = 'pending'"),
                'Newsletter' => Newsletter::recipients(),
                'Spiele in 24 Stunden' => $count('SELECT COUNT(*) FROM runs WHERE started > ?', [microtime(true) - 86400]),
                'abgelehnte Ergebnisse' => $count("SELECT COUNT(*) FROM runs WHERE status = 'rejected'"),
            ],
            'queue' => $count('SELECT COUNT(*) FROM mail_queue'),
            'queueError' => Db::value('SELECT last_error FROM mail_queue WHERE last_error IS NOT NULL ORDER BY id DESC LIMIT 1') ?: null,
            'cron' => Db::meta('cron_last'),
            'log' => Db::all('SELECT a.*, u.name FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id ORDER BY a.id DESC LIMIT 15'),
        ]);
    }

    // ---- Spieler ----

    public static function players(): Response
    {
        self::guard();
        $q = trim(Http::query('q'));
        $like = '%' . addcslashes($q, '%_\\') . '%';
        return self::page('players', 'Spieler', [
            'q' => $q,
            'players' => Db::all('SELECT u.id, u.name, u.email, u.status, u.newsletter, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM scores s WHERE s.user_id = u.id) AS scores
                FROM users u WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.id DESC LIMIT 100', [$like, $like]),
        ]);
    }

    public static function playerAction(string $id): Response
    {
        $admin = self::guard();
        $user = Users::byId((int) $id) ?? throw new HttpError(404);
        $action = Http::post('action');
        $back = fn (string $m): Response => Response::redirect("/admin/spieler?m=$m");
        if ((int) $user['id'] === (int) $admin['id'] && $action !== 'umbenennen') {
            return $back('selbst');
        }
        switch ($action) {
            case 'sperren':
                Db::run("UPDATE users SET status = 'blocked' WHERE id = ? AND status = 'active'", [$user['id']]);
                Session::destroyAll((int) $user['id']);
                self::log($admin, 'Konto gesperrt', $user['name']);
                return $back('gesperrt');
            case 'entsperren':
                Db::run("UPDATE users SET status = 'active' WHERE id = ? AND status = 'blocked'", [$user['id']]);
                self::log($admin, 'Konto entsperrt', $user['name']);
                return $back('entsperrt');
            case 'umbenennen':
                $input = Http::post('name');
                if (PlayerName::problem($input) !== null) {
                    return $back('name');
                }
                $name = (string) PlayerName::clean($input);
                Db::run('UPDATE users SET name = ?, name_key = ? WHERE id = ?', [$name, PlayerName::key($name), $user['id']]);
                self::log($admin, 'Spielname geändert', $user['name'] . ' → ' . $name);
                return $back('umbenannt');
            case 'loeschen':
                Users::delete($user);
                self::log($admin, 'Konto gelöscht', 'Konto ' . $user['id']);
                return $back('geloescht');
        }
        throw new HttpError(400, 'Unbekannte Aktion.');
    }

    // ---- Highscores ----

    public static function scores(): Response
    {
        self::guard();
        $slug = Http::query('spiel') ?: (string) array_key_first(Games::all());
        $game = Games::get($slug);
        return self::page('scores', 'Highscores', [
            'game' => $game,
            'games' => Games::all(),
            'lists' => ['Alle Zeiten' => Scores::top($slug, 50), 'Letzte 24 Stunden' => Scores::day($slug, 50), 'Mit Speicherpunkten' => Scores::top($slug, 50, true)],
        ]);
    }

    public static function deleteScore(string $id): Response
    {
        $admin = self::guard();
        $row = Db::one('SELECT s.*, u.name FROM scores s LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ?', [(int) $id]) ?? throw new HttpError(404);
        Db::run('DELETE FROM scores WHERE id = ?', [$row['id']]);
        self::log($admin, 'Highscore gelöscht', "{$row['game']}: " . ($row['name'] ?? $row['guest_name']) . ' ' . $row['score']);
        return Response::redirect('/admin/highscores?spiel=' . $row['game'] . '&m=geloescht');
    }

    // ---- Newsletter ----

    public static function newsletters(): Response
    {
        self::guard();
        return self::page('newsletters', 'Newsletter', [
            'issues' => Db::all('SELECT * FROM newsletters ORDER BY id DESC LIMIT 100'),
            'recipients' => Newsletter::recipients(),
        ]);
    }

    public static function newsletterForm(string $id = 'neu'): Response
    {
        $admin = self::guard();
        $issue = $id === 'neu'
            ? ['id' => null, 'subject' => '', 'body' => "Hallo {{name}},\n\n", 'status' => 'draft']
            : Db::one('SELECT * FROM newsletters WHERE id = ?', [(int) $id]) ?? throw new HttpError(404);
        return self::page('newsletter', $issue['subject'] ?: 'Neue Ausgabe', [
            'issue' => $issue,
            'recipients' => Newsletter::recipients(),
            'preview' => Markup::html(str_replace('{{name}}', $admin['name'], $issue['body'])),
        ]);
    }

    public static function newsletterAction(string $id = 'neu'): Response
    {
        $admin = self::guard();
        $action = Http::post('action');
        $subject = trim((string) preg_replace('/\s+/', ' ', Http::post('subject')));
        $body = trim(Http::post('body'));

        if ($action === 'loeschen') {
            Db::run("DELETE FROM newsletters WHERE id = ? AND status = 'draft'", [(int) $id]);
            return Response::redirect('/admin/newsletter?m=geloescht');
        }
        // Speichern gehört zu jeder anderen Aktion dazu: Verschickt wird immer, was gerade im Formular steht
        if ($subject === '' || $body === '' || iconv_strlen($subject, 'UTF-8') > 150 || strlen($body) > 100000) {
            return self::page('newsletter', 'Newsletter', [
                'issue' => ['id' => $id === 'neu' ? null : (int) $id, 'subject' => $subject, 'body' => $body, 'status' => 'draft'],
                'recipients' => Newsletter::recipients(),
                'preview' => Markup::html($body),
                'error' => 'Betreff (höchstens 150 Zeichen) und Text dürfen nicht leer sein.',
            ], 422);
        }
        if ($id === 'neu') {
            Db::run('INSERT INTO newsletters (subject, body, created_at) VALUES (?, ?, ?)', [$subject, $body, Db::time()]);
            $id = (string) Db::lastId();
        } else {
            $issue = Db::one('SELECT * FROM newsletters WHERE id = ?', [(int) $id]) ?? throw new HttpError(404);
            if ($issue['status'] !== 'draft') {
                throw new HttpError(409, 'Diese Ausgabe ist schon unterwegs und lässt sich nicht mehr ändern.');
            }
            Db::run("UPDATE newsletters SET subject = ?, body = ? WHERE id = ? AND status = 'draft'", [$subject, $body, (int) $id]);
        }
        if ($action === 'test') {
            $mail = Newsletter::compose(['subject' => '[Test] ' . $subject, 'body' => $body], $admin);
            try {
                Mailer::send($admin['email'], $mail);
            } catch (Throwable $e) {
                error_log('Newsletter-Test: ' . $e->getMessage());
                return Response::redirect("/admin/newsletter/$id?m=testfehler");
            }
            return Response::redirect("/admin/newsletter/$id?m=test");
        }
        if ($action === 'senden') {
            if (Http::post('sure') !== '1') {
                return self::page('newsletter', $subject, [
                    'issue' => ['id' => (int) $id, 'subject' => $subject, 'body' => $body, 'status' => 'draft'],
                    'recipients' => Newsletter::recipients(),
                    'preview' => Markup::html(str_replace('{{name}}', $admin['name'], $body)),
                    'error' => 'Setz zum Verschicken das Häkchen neben dem Knopf. Die Ausgabe ist gespeichert.',
                ], 422);
            }
            if (Newsletter::queue((int) $id)) {
                self::log($admin, 'Newsletter verschickt', $subject);
            }
            return Response::redirect("/admin/newsletter/$id?m=versand");
        }
        return Response::redirect("/admin/newsletter/$id?m=gespeichert");
    }
}
