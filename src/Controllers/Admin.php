<?php
declare(strict_types=1);

namespace Portal\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use Portal\{Db, Games, Http, HttpError, Invites, Lang, Mailer, Markup, Newsletter, PlayerName, Response, Scores, Session, Users, View};
use Throwable;

// Admin area: only with the admin role (or an address from admin_emails) and only with two-factor login
final class Admin
{
    private const ROLE_NAMES = ['player' => 'Spieler', 'test-player' => 'Tester', 'admin' => 'Admin'];
    private const STAGE_NAMES = ['admin' => 'Nur Admins', 'test' => 'Tester', 'public' => 'Alle'];

    private static function guard(): array
    {
        $u = Session::user() ?? throw new HttpError(401);
        if (Users::role($u) !== 'admin') {
            throw new HttpError(404); // Don't reveal that there is anything here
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
        'saved' => 'Gespeichert.',
        'test' => 'Testausgabe an deine Adresse geschickt.',
        'test-failed' => 'Der Testversand ist fehlgeschlagen. Der Grund steht im Fehlerprotokoll des Servers.',
        'sending' => 'Der Versand läuft. Die E-Mails gehen in Portionen mit dem nächsten Cron-Lauf raus.',
        'deleted' => 'Gelöscht.',
        'blocked' => 'Konto gesperrt. Highscores sind ausgeblendet, alle Geräte abgemeldet.',
        'unblocked' => 'Konto entsperrt.',
        'renamed' => 'Spielname geändert.',
        'name' => 'Dieser Name geht nicht: Er ist vergeben, gesperrt oder entspricht nicht den Regeln.',
        'self' => 'Dein eigenes Konto kannst du hier nicht sperren oder löschen.',
        'role' => 'Rolle gespeichert.',
        'self-role' => 'Deine eigene Admin-Rolle kannst du nicht abgeben. Das muss ein anderer Admin tun.',
        'config-admin' => 'Diese Adresse steht in admin_emails der Konfiguration und bleibt deshalb Admin.',
        'invited' => 'Einladung verschickt.',
        'withdrawn' => 'Einladung zurückgezogen. Der Link gilt nicht mehr.',
        'account-exists' => 'Zu dieser Adresse gibt es inzwischen ein Konto.',
        'open' => 'Jeder kann jetzt ein Konto anlegen.',
        'closed' => 'Neue Konten gibt es jetzt nur noch mit Einladung.',
        'release' => 'Freigabe gespeichert.',
        'when' => 'Diesen Zeitpunkt verstehe ich nicht. Bitte Datum und Uhrzeit auswählen.',
        'order' => 'Für alle kann ein Spiel nicht vor den Testern freigeschaltet werden.',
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

    // ---- Players ----

    public static function players(): Response
    {
        $admin = self::guard();
        $q = trim(Http::query('q'));
        $like = '%' . addcslashes($q, '%_\\') . '%';
        return self::page('players', 'Spieler', [
            'q' => $q,
            'players' => Db::all('SELECT u.id, u.name, u.email, u.status, u.role, u.totp_secret IS NOT NULL AS mfa, u.newsletter, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM scores s WHERE s.user_id = u.id) AS scores
                FROM users u WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.id DESC LIMIT 100', [$like, $like]),
            'roles' => self::ROLE_NAMES,
            'me' => (int) $admin['id'],
            'edit' => (int) Http::query('edit'), // edit row that is open without JavaScript
        ]);
    }

    public static function playerAction(string $id): Response
    {
        $admin = self::guard();
        $user = Users::byId((int) $id) ?? throw new HttpError(404);
        $action = Http::post('action');
        $back = fn (string $m): Response => Response::redirect("/admin/players?m=$m");
        $self = (int) $user['id'] === (int) $admin['id'];
        if ($self && $action !== 'rename' && $action !== 'role') {
            return $back('self');
        }
        switch ($action) {
            case 'role':
                $role = Http::post('role');
                if (!in_array($role, Users::ROLES, true)) {
                    throw new HttpError(400, 'Unbekannte Rolle.');
                }
                // Nobody gives up their own admin role: that way there is always one admin left
                if ($role !== 'admin' && Users::role($user) === 'admin') {
                    if ($self) {
                        return $back('self-role');
                    }
                    if (Users::isAdminAddress($user['email'])) {
                        return $back('config-admin');
                    }
                }
                if ($role !== $user['role']) {
                    Db::run('UPDATE users SET role = ? WHERE id = ?', [$role, $user['id']]);
                    self::log($admin, 'Rolle geändert', $user['name'] . ': ' . self::ROLE_NAMES[$user['role']] . ' → ' . self::ROLE_NAMES[$role]);
                }
                return $back('role');
            case 'block':
                Db::run("UPDATE users SET status = 'blocked' WHERE id = ? AND status = 'active'", [$user['id']]);
                Session::destroyAll((int) $user['id']);
                self::log($admin, 'Konto gesperrt', $user['name']);
                return $back('blocked');
            case 'unblock':
                Db::run("UPDATE users SET status = 'active' WHERE id = ? AND status = 'blocked'", [$user['id']]);
                self::log($admin, 'Konto entsperrt', $user['name']);
                return $back('unblocked');
            case 'rename':
                $input = Http::post('name');
                if (PlayerName::problem($input) !== null) {
                    return $back('name');
                }
                $name = (string) PlayerName::clean($input);
                Db::run('UPDATE users SET name = ?, name_key = ? WHERE id = ?', [$name, PlayerName::key($name), $user['id']]);
                self::log($admin, 'Spielname geändert', $user['name'] . ' → ' . $name);
                return $back('renamed');
            case 'delete':
                Users::delete($user);
                self::log($admin, 'Konto gelöscht', 'Konto ' . $user['id']);
                return $back('deleted');
        }
        throw new HttpError(400, 'Unbekannte Aktion.');
    }

    // ---- Games: who sees them, from when ----

    public static function games(): Response
    {
        self::guard();
        $now = Db::time();
        $games = [];
        foreach (Games::all() as $slug => $g) {
            // The next planned point in time that changes who sees the game
            $times = array_filter([$g['test_at'], $g['public_at']], fn (?string $at): bool => $at !== null && $at > $now);
            sort($times);
            $next = null;
            foreach ($times as $at) {
                $stage = Games::stageAt($g, $at);
                if ($stage !== $g['stage']) {
                    $next = ['at' => $at, 'stage' => $stage];
                    break;
                }
            }
            // Test players also see a game everyone sees
            $testFrom = $g['public_at'] !== null && ($g['test_at'] === null || $g['public_at'] < $g['test_at']) ? $g['public_at'] : $g['test_at'];
            $games[$slug] = $g + ['next' => $next, 'test_from' => $testFrom];
        }
        return self::page('games', 'Spiele', ['games' => $games, 'now' => $now, 'stages' => self::STAGE_NAMES]);
    }

    public static function gameAction(string $slug): Response
    {
        $admin = self::guard();
        $game = Games::all()[$slug] ?? throw new HttpError(404);
        $now = Db::time();
        [$test, $public] = [$game['test_at'], $game['public_at']];
        $back = fn (string $m): Response => Response::redirect("/admin/games?m=$m#g-$slug");
        switch (Http::post('action')) {
            case 'schedule':
                $test = self::when(Http::post('test_at'));
                $public = self::when(Http::post('public_at'));
                if ($test === false || $public === false) {
                    return $back('when');
                }
                if ($test !== null && $public !== null && $public < $test) {
                    return $back('order');
                }
                break;
            case 'test': // test players from now on; a game everyone sees goes back to the test players
                if ($test === null || $test > $now) {
                    $test = $now;
                }
                if ($public !== null && $public <= $now) {
                    $public = null;
                }
                break;
            case 'public':
                $public = $now;
                break;
            case 'admin':
                $test = $public = null;
                break;
            default:
                throw new HttpError(400, 'Unbekannte Aktion.');
        }
        if ([$test, $public] !== [$game['test_at'], $game['public_at']]) {
            Games::setRelease($slug, $test, $public);
            $at = fn (?string $utc): string => $utc === null ? '–' : View::date($utc, 'd.m.Y H:i');
            self::log($admin, 'Freigabe geändert', "{$game['title']}: Tester {$at($test)}, alle {$at($public)}");
        }
        return $back('release');
    }

    // Point in time from a datetime-local field (German time) as UTC; empty: null, unreadable: false
    private static function when(string $input): string|false|null
    {
        if (trim($input) === '') {
            return null;
        }
        $berlin = new DateTimeZone('Europe/Berlin');
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s'] as $format) {
            $local = DateTimeImmutable::createFromFormat("!$format", trim($input), $berlin);
            if ($local !== false && $local->format($format) === trim($input)) {
                return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            }
        }
        return false;
    }

    // ---- High scores ----

    public static function scores(): Response
    {
        self::guard();
        $slug = Http::query('game') ?: (string) array_key_first(Games::all());
        $game = Games::get($slug);
        return self::page('scores', 'Highscores', [
            'game' => $game,
            'games' => Games::all(),
            'lists' => ['Alle Zeiten' => Scores::top($slug, 50), 'Letzte 24 Stunden' => Scores::day($slug, 50), 'Ab späterem Level' => Scores::top($slug, 50, true)],
        ]);
    }

    public static function deleteScore(string $id): Response
    {
        $admin = self::guard();
        $row = Db::one('SELECT s.*, u.name FROM scores s LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ?', [(int) $id]) ?? throw new HttpError(404);
        Db::run('DELETE FROM scores WHERE id = ?', [$row['id']]);
        self::log($admin, 'Highscore gelöscht', "{$row['game']}: " . ($row['name'] ?? $row['guest_name']) . ' ' . $row['score']);
        return Response::redirect('/admin/highscores?game=' . $row['game'] . '&m=deleted');
    }

    // ---- Invitations ----

    public static function invites(?string $error = null, array $old = []): Response
    {
        self::guard();
        return self::page('invites', 'Einladungen', [
            'invites' => Db::all('SELECT i.*, u.name AS player, a.name AS admin FROM invites i
                LEFT JOIN users u ON u.id = i.user_id LEFT JOIN users a ON a.id = i.invited_by ORDER BY i.id DESC LIMIT 200'),
            'open' => Invites::open(),
            'error' => $error,
            'old' => $old + ['email' => '', 'lang' => 'de', 'message' => ''],
        ], $error ? 422 : 200);
    }

    public static function inviteAction(): Response
    {
        $admin = self::guard();
        $action = Http::post('action');
        if ($action === 'open' || $action === 'close') {
            Invites::setOpen($action === 'open');
            self::log($admin, $action === 'open' ? 'Registrierung für alle geöffnet' : 'Registrierung nur mit Einladung', '');
            return Response::redirect('/admin/invites?m=' . ($action === 'open' ? 'open' : 'closed'));
        }
        $input = trim(Http::post('email'));
        $lang = isset(Lang::NAMES[Http::post('lang')]) ? Http::post('lang') : 'de';
        $message = trim((string) preg_replace('/\s+/u', ' ', Http::post('message')));
        $old = ['email' => $input, 'lang' => $lang, 'message' => $message];
        $email = Users::normalizeEmail($input);
        if ($email === null) {
            return self::invites('Bitte gib eine gültige E-Mail-Adresse ein.', $old);
        }
        if (iconv_strlen($message, 'UTF-8') > Invites::MESSAGE_MAX) {
            return self::invites('Die persönliche Zeile darf höchstens ' . Invites::MESSAGE_MAX . ' Zeichen haben.', $old);
        }
        $problem = Invites::send($admin, $email, $lang, $message);
        if ($problem !== null) {
            return self::invites($problem, $old);
        }
        self::log($admin, 'Einladung verschickt', Invites::mask($email));
        return Response::redirect('/admin/invites?m=invited');
    }

    public static function inviteItemAction(string $id): Response
    {
        $admin = self::guard();
        $invite = Db::one('SELECT * FROM invites WHERE id = ? AND accepted_at IS NULL', [(int) $id]) ?? throw new HttpError(404);
        switch (Http::post('action')) {
            case 'resend':
                if (Invites::send($admin, $invite['email'], $invite['lang'], $invite['message']) !== null) {
                    Db::run('DELETE FROM invites WHERE id = ?', [$invite['id']]);
                    return Response::redirect('/admin/invites?m=account-exists');
                }
                self::log($admin, 'Einladung erneut verschickt', Invites::mask($invite['email']));
                return Response::redirect('/admin/invites?m=invited');
            case 'withdraw':
                Db::run('DELETE FROM invites WHERE id = ? AND accepted_at IS NULL', [$invite['id']]);
                self::log($admin, 'Einladung zurückgezogen', Invites::mask($invite['email']));
                return Response::redirect('/admin/invites?m=withdrawn');
        }
        throw new HttpError(400, 'Unbekannte Aktion.');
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

    public static function newsletterForm(string $id = 'new'): Response
    {
        $admin = self::guard();
        $issue = $id === 'new'
            ? ['id' => null, 'subject' => '', 'body' => "Hallo {{name}},\n\n", 'status' => 'draft']
            : Db::one('SELECT * FROM newsletters WHERE id = ?', [(int) $id]) ?? throw new HttpError(404);
        return self::page('newsletter', $issue['subject'] ?: 'Neue Ausgabe', [
            'issue' => $issue,
            'recipients' => Newsletter::recipients(),
            'preview' => Markup::html(str_replace('{{name}}', $admin['name'], $issue['body'])),
        ]);
    }

    public static function newsletterAction(string $id = 'new'): Response
    {
        $admin = self::guard();
        $action = Http::post('action');
        $subject = trim((string) preg_replace('/\s+/', ' ', Http::post('subject')));
        $body = trim(Http::post('body'));

        if ($action === 'delete') {
            Db::run("DELETE FROM newsletters WHERE id = ? AND status = 'draft'", [(int) $id]);
            return Response::redirect('/admin/newsletter?m=deleted');
        }
        // Saving is part of every other action: what gets sent is always what is in the form right now
        if ($subject === '' || $body === '' || iconv_strlen($subject, 'UTF-8') > 150 || strlen($body) > 100000) {
            return self::page('newsletter', 'Newsletter', [
                'issue' => ['id' => $id === 'new' ? null : (int) $id, 'subject' => $subject, 'body' => $body, 'status' => 'draft'],
                'recipients' => Newsletter::recipients(),
                'preview' => Markup::html($body),
                'error' => 'Betreff (höchstens 150 Zeichen) und Text dürfen nicht leer sein.',
            ], 422);
        }
        if ($id === 'new') {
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
                return Response::redirect("/admin/newsletter/$id?m=test-failed");
            }
            return Response::redirect("/admin/newsletter/$id?m=test");
        }
        if ($action === 'send') {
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
            return Response::redirect("/admin/newsletter/$id?m=sending");
        }
        return Response::redirect("/admin/newsletter/$id?m=saved");
    }
}
