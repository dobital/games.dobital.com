<?php
declare(strict_types=1);

namespace Portal;

use RuntimeException;

// Game directory: every game has games/<slug>/game.php with its details. The validation rules
// (validate.php, gamedata.json) and the playable files (public/play/<slug>) come from the game's build
// and are added with bin/import-game.php.
// Who sees a game is its release stage: only admins, also test players, or everyone. The admin area sets
// from when (table game_release); a new game starts with 'release' from game.php, without it only admins see
// it. Page, files and API answer everyone who may not see the game with 404, just like for an unknown game.
final class Games
{
    public const STAGES = ['admin', 'test', 'public'];

    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            $games = [];
            $release = array_column(Db::all('SELECT game, test_at, public_at FROM game_release'), null, 'game');
            $now = Db::time();
            foreach (glob(Config::get('games_dir') . '/*/game.php') ?: [] as $file) {
                $slug = basename(dirname($file));
                $conf = require $file;
                // older entries said 'published' => true instead of 'release' => 'public'
                $initial = $conf['release'] ?? (($conf['published'] ?? null) === true ? 'public' : 'admin');
                $games[$slug] = $conf + [
                    'slug' => $slug,
                    'order' => 100,
                    'max_hours' => 6,
                    'level_word' => 'Level',
                    'save_state' => [],
                    'exclusive' => [],
                    'installed' => is_file(Config::get('play_dir') . "/$slug/index.html") && is_file(dirname($file) . '/validate.php') && is_file(dirname($file) . '/gamedata.json'),
                ];
                $row = $release[$slug] ?? self::firstRelease($slug, $initial);
                $stage = self::stageAt($row, $now);
                // published: everyone sees it; results from before only count in lists while it isn't
                $games[$slug] = ['test_at' => $row['test_at'], 'public_at' => $row['public_at'], 'stage' => $stage, 'published' => $stage === 'public'] + $games[$slug];
            }
            uasort($games, fn ($a, $b) => [$a['order'], $a['title']] <=> [$b['order'], $b['title']]);
            self::$all = $games;
        }
        return self::$all;
    }

    // The games the visitor may see: the published ones, test players also those in the test stage, admins all
    public static function visible(): array
    {
        return array_filter(self::all(), fn (array $game): bool => match ($game['stage']) {
            'public' => true,
            'test' => Session::isTester(),
            default => Session::hasAdminRole(),
        });
    }

    // Stage at a point in time (UTC, database format) from the release times
    public static function stageAt(array $row, string $now): string
    {
        return match (true) {
            $row['public_at'] !== null && $row['public_at'] <= $now => 'public',
            $row['test_at'] !== null && $row['test_at'] <= $now => 'test',
            default => 'admin',
        };
    }

    // Release times of a game the portal sees for the first time, from 'release' in game.php
    private static function firstRelease(string $slug, mixed $stage): array
    {
        $now = Db::time();
        $row = ['test_at' => $stage === 'test' ? $now : null, 'public_at' => $stage === 'public' ? $now : null];
        Db::run('INSERT IGNORE INTO game_release (game, test_at, public_at, updated_at) VALUES (?, ?, ?, ?)', [$slug, $row['test_at'], $row['public_at'], $now]);
        return Db::one('SELECT test_at, public_at FROM game_release WHERE game = ?', [$slug]) ?? $row;
    }

    // Set the release times (UTC or null) from the admin area
    public static function setRelease(string $slug, ?string $testAt, ?string $publicAt): void
    {
        Db::run('INSERT INTO game_release (game, test_at, public_at, updated_at) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE test_at = VALUES(test_at), public_at = VALUES(public_at), updated_at = VALUES(updated_at)', [$slug, $testAt, $publicAt, Db::time()]);
        self::$all = null;
    }

    public static function get(string $slug): array
    {
        return self::visible()[$slug] ?? throw new HttpError(404);
    }

    public static function data(string $slug): array
    {
        static $cache = [];
        return $cache[$slug] ??= json_decode((string) file_get_contents(Config::get('games_dir') . "/$slug/gamedata.json"), true)
            ?? throw new RuntimeException("games/$slug/gamedata.json fehlt oder ist ungültig");
    }

    public static function maxLevel(string $slug): int
    {
        return (int) max(array_column(self::data($slug)['levels'], 'level'));
    }

    // Call one of the game's validation rules: clean_stats, level_errors, level_score or clean_name
    public static function rule(array $game, string $rule, mixed ...$args): mixed
    {
        require_once Config::get('games_dir') . "/{$game['slug']}/validate.php";
        return ("{$game['prefix']}_$rule")(...$args);
    }

    // Reduce a save point's state to the allowed fields and value ranges.
    // $schema: field => [min, max] or nested field => [subfield => [min, max]]
    public static function cleanState(array $schema, mixed $state): array
    {
        $clean = [];
        foreach ($schema as $key => $rule) {
            $value = is_array($state) ? ($state[$key] ?? null) : null;
            $clean[$key] = array_is_list($rule)
                ? max($rule[0], min($rule[1], is_int($value) || is_float($value) ? (int) $value : $rule[0]))
                : self::cleanState($rule, $value);
        }
        return $clean;
    }

    public static function reached(array $game, array $entry): string
    {
        return $entry['victory'] ? t('durchgespielt') : self::text($game, 'level_word') . ' ' . $entry['level'];
    }

    // Text from game.php in the current language: either one text for all or ['de' => …, 'en' => …, 'fr' => …]
    public static function text(array $game, string $key): mixed
    {
        return self::label($game[$key] ?? '');
    }

    public static function label(mixed $value): mixed
    {
        return is_array($value) && isset($value['de']) ? $value[Lang::current()] ?? $value['de'] : $value;
    }

    // The keys under which the games store their language in the browser
    public static function langKeys(): array
    {
        return array_values(array_filter(array_column(self::visible(), 'lang_key')));
    }
}
