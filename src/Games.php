<?php
declare(strict_types=1);

namespace Portal;

use RuntimeException;

// Game directory: every game has games/<slug>/game.php with its details. The validation rules
// (validate.php, gamedata.json) and the playable files (public/play/<slug>) come from the game's build
// and are added with bin/import-game.php. A game with 'published' => false only exists for test players
// and admins: page, files and API answer everyone else with 404.
final class Games
{
    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            $games = [];
            foreach (glob(Config::get('games_dir') . '/*/game.php') ?: [] as $file) {
                $slug = basename(dirname($file));
                $games[$slug] = (require $file) + [
                    'slug' => $slug,
                    'order' => 100,
                    'max_hours' => 6,
                    'level_word' => 'Level',
                    'save_state' => [],
                    'exclusive' => [],
                    'published' => true,
                    'installed' => is_file(Config::get('play_dir') . "/$slug/index.html") && is_file(dirname($file) . '/validate.php') && is_file(dirname($file) . '/gamedata.json'),
                ];
            }
            uasort($games, fn ($a, $b) => [$a['order'], $a['title']] <=> [$b['order'], $b['title']]);
            self::$all = $games;
        }
        return self::$all;
    }

    // The games the visitor may see: all published ones, for test players and admins also the others
    public static function visible(): array
    {
        return array_filter(self::all(), fn (array $game): bool => $game['published'] || Session::isTester());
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
