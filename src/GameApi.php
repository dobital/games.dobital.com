<?php
declare(strict_types=1);

namespace Portal;

// Game API under /play/<slug>/api/. start, level, submit and scores behave like the
// PHP API every game brings along, so the games run unchanged. New is everything around
// the account: me, saves, save, exclusive and starting at a completed level. The server always computes
// the points with the game's rules.
final class GameApi
{
    public const SLOTS = 3;

    public static function handle(string $slug, string $endpoint): Response
    {
        $methods = ['start' => 'POST', 'level' => 'POST', 'submit' => 'POST', 'save' => 'POST', 'scores' => 'GET', 'me' => 'GET', 'saves' => 'GET', 'exclusive' => 'GET'];
        $game = Games::visible()[$slug] ?? null; // not released: only for test players or admins
        if (!$game || !$game['installed'] || !isset($methods[$endpoint])) {
            return self::fail('not_found', 404);
        }
        if (Http::method() !== $methods[$endpoint]) {
            return self::fail('method', 405);
        }
        if ($methods[$endpoint] === 'GET') {
            return self::$endpoint($game);
        }
        // JSON from this site only. Other sites cannot send this content type without permission.
        if (Http::isCrossSite() || !str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            return self::fail('forbidden', 403);
        }
        $in = json_decode((string) file_get_contents('php://input', false, null, 0, 65536), true);
        return is_array($in) ? self::$endpoint($game, $in) : self::fail('bad_request', 400);
    }

    private static function ok(array $data = []): Response
    {
        return Response::json(['ok' => true] + $data);
    }

    private static function fail(string $error, int $status): Response
    {
        return Response::json(['ok' => false, 'error' => $error], $status);
    }

    // Who is playing? Lets a game control name entry, language, level choice, "continue" and exclusive levels.
    private static function me(array $game): Response
    {
        $u = Session::user();
        return self::ok([
            'member' => $u !== null,
            'name' => $u['name'] ?? null,
            'lang' => Lang::current(),
            'unlocked' => $u ? self::unlocked($game, (int) $u['id']) : 1,
            'slots' => self::SLOTS,
            'saves' => $u ? self::saveList($game, (int) $u['id']) : [],
            'exclusive' => self::exclusiveList($game),
        ]);
    }

    // Highest level a new game may start at: every completed level, level 1 always
    private static function unlocked(array $game, int $userId): int
    {
        $done = (int) Db::value('SELECT level_done FROM progress WHERE user_id = ? AND game = ?', [$userId, $game['slug']]);
        return max(1, min($done, Games::maxLevel($game['slug'])));
    }

    private static function scores(array $game): Response
    {
        return self::ok(['scores' => Scores::top($game['slug'], 10), 'day' => Scores::day($game['slug'], 5)]);
    }

    // New game; with save: starting from this save point, with level: at a level the player has completed
    private static function start(array $game, array $in): Response
    {
        $u = Session::user();
        $ip = Http::ipHash();
        $now = microtime(true);
        if ((int) Db::value('SELECT COUNT(*) FROM runs WHERE ip_hash = ? AND started > ?', [$ip, $now - 3600]) >= (int) Config::get('runs_per_hour')) {
            return self::fail('rate', 429);
        }
        $save = null;
        if (isset($in['save'])) {
            if (!$u) {
                return self::fail('login', 401);
            }
            $save = Db::one('SELECT * FROM saves WHERE user_id = ? AND game = ? AND slot = ?', [$u['id'], $game['slug'], (int) $in['save']]);
            if (!$save) {
                return self::fail('save', 404);
            }
        }
        $level = (int) ($save['level'] ?? 1);
        if (!$save && isset($in['level']) && $in['level'] !== 1) {
            if (!$u) {
                return self::fail('login', 401);
            }
            if (!is_int($in['level']) || $in['level'] < 1 || $in['level'] > self::unlocked($game, (int) $u['id'])) {
                return self::fail('locked', 403);
            }
            $level = $in['level'];
        }
        $total = (int) ($save['score'] ?? 0);
        $id = bin2hex(random_bytes(16));
        Db::run('INSERT INTO runs (id, game, user_id, started, last_report, first_level, next_level, total, continues, ip_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $game['slug'], $u['id'] ?? null, $now, $now, $level, $level, $total, $save ? $save['continues'] + 1 : 0, $ip]);
        $out = ['run' => $id, 'player' => $u['name'] ?? null];
        if ($save) {
            $out += ['level' => $level, 'score' => $total, 'state' => json_decode($save['state'], true)];
        }
        return self::ok($out);
    }

    // Lock and load the running game; $fn gets it and returns the response
    private static function withRun(array $game, array $in, callable $fn): Response
    {
        $id = $in['run'] ?? null;
        if (!is_string($id) || !preg_match('/^[0-9a-f]{32}$/', $id)) {
            return self::fail('run', 400);
        }
        return Db::tx(function () use ($game, $id, $fn): Response {
            $run = Db::one('SELECT * FROM runs WHERE id = ? AND game = ? FOR UPDATE', [$id, $game['slug']]);
            if ($run && $run['status'] === 'rejected') {
                return self::fail('implausible', 422);
            }
            if (!$run || $run['status'] !== 'active' || microtime(true) - $run['started'] > $game['max_hours'] * 3600) {
                return self::fail('run', 409);
            }
            return $fn($run);
        });
    }

    // Impossible values: the whole game is invalid from now on. Only the log knows the reason.
    private static function reject(array $run, string $reason): Response
    {
        Db::run("UPDATE runs SET status = 'rejected', reason = ? WHERE id = ?", [substr($reason, 0, 120), $run['id']]);
        return self::fail('implausible', 422);
    }

    private static function problems(array $game, array $run, array $stats, bool $partial): array
    {
        $seconds = (microtime(true) - (float) $run['last_report']) * (float) Config::get('game_time_scale');
        return [Games::rule($game, 'level_errors', $stats, Games::data($game['slug']), $seconds, $partial, 0.9), $seconds];
    }

    // Report a completed level
    private static function level(array $game, array $in): Response
    {
        $data = Games::data($game['slug']);
        $stats = Games::rule($game, 'clean_stats', $in['stats'] ?? null, $data);
        if ($stats === null) {
            return self::fail('bad_request', 400);
        }
        return self::withRun($game, $in, function (array $run) use ($game, $data, $stats): Response {
            if ($stats['level'] !== (int) $run['next_level']) {
                return self::reject($run, 'level');
            }
            [$errors, $seconds] = self::problems($game, $run, $stats, false);
            if ($errors) {
                return self::reject($run, implode(',', $errors));
            }
            $score = Games::rule($game, 'level_score', $stats, $data, true);
            Db::run('INSERT INTO run_levels (run_id, level, score, seconds, stats) VALUES (?, ?, ?, ?, ?)', [$run['id'], $stats['level'], $score, $seconds, json_encode($stats)]);
            Db::run('UPDATE runs SET next_level = next_level + 1, total = total + ?, last_report = ? WHERE id = ?', [$score, microtime(true), $run['id']]);
            if ($run['user_id'] !== null) {
                Db::run('INSERT INTO progress (user_id, game, level_done, updated_at) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE updated_at = IF(level_done < VALUES(level_done), VALUES(updated_at), updated_at), level_done = GREATEST(level_done, VALUES(level_done))',
                    [$run['user_id'], $game['slug'], $stats['level'], Db::time()]);
            }
            return self::ok(['score' => $score]);
        });
    }

    // Submit the result, once per game. partial = level in progress at game over, none = everything completed
    private static function submit(array $game, array $in): Response
    {
        $data = Games::data($game['slug']);
        $partial = null;
        if (isset($in['partial'])) {
            $partial = Games::rule($game, 'clean_stats', $in['partial'], $data);
            if ($partial === null) {
                return self::fail('bad_request', 400);
            }
        }
        $u = Session::user();
        $guest = $u ? null : Games::rule($game, 'clean_name', $in['name'] ?? null);
        if (!$u && $guest === null) {
            return self::fail('name', 400);
        }
        // A guest cannot appear under a player's name
        if ($guest !== null && (PlayerName::isForbidden($guest) || PlayerName::isTaken($guest))) {
            $guest = 'GAST';
        }
        return self::withRun($game, $in, function (array $run) use ($game, $data, $partial, $u, $guest): Response {
            // The result belongs to the account the game was started with, otherwise to the one logged in now
            if ($run['user_id'] !== null && (int) $run['user_id'] !== (int) ($u['id'] ?? 0)) {
                return self::fail('run', 409);
            }
            $max = Games::maxLevel($game['slug']);
            $next = (int) $run['next_level'];
            $total = (int) $run['total'];
            if ($partial === null && $next <= $max) {
                return self::reject($run, 'victory');
            }
            if ($partial !== null) {
                if ($partial['level'] !== $next) {
                    return self::reject($run, 'level');
                }
                [$errors] = self::problems($game, $run, $partial, true);
                if ($errors) {
                    return self::reject($run, implode(',', $errors));
                }
                $total += Games::rule($game, 'level_score', $partial, $data, false);
            }
            $continued = (int) $run['continues'] > 0 || (int) $run['first_level'] > 1;
            Db::run('INSERT INTO scores (game, run_id, user_id, guest_name, score, level, victory, continues, first_level, test, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$game['slug'], $run['id'], $u['id'] ?? null, $guest, $total, min($next, $max), $partial === null, $run['continues'], $run['first_level'], !$game['published'], Db::time()]);
            Db::run("UPDATE runs SET status = 'done', total = ?, user_id = ? WHERE id = ?", [$total, $u['id'] ?? null, $run['id']]);
            return self::ok([
                'score' => $total,
                'name' => $u['name'] ?? $guest,
                'rank' => Scores::rank($game['slug'], $total, $continued),
                'continued' => $continued,
                'scores' => Scores::top($game['slug'], 10, $continued),
                'day' => Scores::day($game['slug'], 5),
            ]);
        });
    }

    // ---- Save points (account only) ----

    private static function saveList(array $game, int $userId): array
    {
        return array_map(fn ($s) => [
            'slot' => (int) $s['slot'],
            'level' => (int) $s['level'],
            'score' => (int) $s['score'],
            'continues' => (int) $s['continues'],
            'date' => str_replace(' ', 'T', $s['created_at']) . 'Z',
        ], Db::all('SELECT * FROM saves WHERE user_id = ? AND game = ? ORDER BY slot', [$userId, $game['slug']]));
    }

    private static function saves(array $game): Response
    {
        $u = Session::user();
        return $u ? self::ok(['saves' => self::saveList($game, (int) $u['id'])]) : self::fail('login', 401);
    }

    // Create or overwrite a save point after a completed level. Level and points come from the
    // verified game history on the server; the game only reports lives and equipment (state).
    private static function save(array $game, array $in): Response
    {
        $u = Session::user();
        if (!$u) {
            return self::fail('login', 401);
        }
        $slot = $in['slot'] ?? 1;
        if (!is_int($slot) || $slot < 1 || $slot > self::SLOTS) {
            return self::fail('slot', 400);
        }
        $state = Games::cleanState($game['save_state'], $in['state'] ?? null);
        return self::withRun($game, $in, function (array $run) use ($game, $u, $slot, $state): Response {
            $next = (int) $run['next_level'];
            if ((int) $run['user_id'] !== (int) $u['id']) {
                return self::fail('run', 409);
            }
            if ($next <= (int) $run['first_level'] || $next > Games::maxLevel($game['slug'])) {
                return self::fail('nothing_to_save', 409);
            }
            Db::run('REPLACE INTO saves (user_id, game, slot, level, score, continues, state, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$u['id'], $game['slug'], $slot, $next, $run['total'], $run['continues'], json_encode((object) $state), Db::time()]);
            return self::ok(['saves' => self::saveList($game, (int) $u['id'])]);
        });
    }

    // ---- Exclusive levels ----

    private static function exclusiveList(array $game): array
    {
        return array_map(fn ($id, $title) => ['id' => $id, 'title' => Games::label($title)], array_keys($game['exclusive']), $game['exclusive']);
    }

    // The level data lives outside the public folder and only goes to logged-in players
    private static function exclusive(array $game): Response
    {
        $id = Http::query('id');
        if ($id === '') {
            return self::ok(['exclusive' => self::exclusiveList($game)]);
        }
        if (!isset($game['exclusive'][$id])) {
            return self::fail('not_found', 404);
        }
        if (!Session::user()) {
            return self::fail('login', 401);
        }
        $file = Config::get('games_dir') . "/{$game['slug']}/exclusive/$id.json";
        $level = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        return is_array($level) ? self::ok(['id' => $id, 'level' => $level]) : self::fail('not_found', 404);
    }
}
