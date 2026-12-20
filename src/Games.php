<?php
declare(strict_types=1);

namespace Portal;

use RuntimeException;

// Spieleverzeichnis: Jedes Spiel hat games/<kürzel>/game.php mit seinen Angaben. Die Prüfregeln
// (validate.php, gamedata.json) und die spielbaren Dateien (public/play/<kürzel>) stammen aus dem Build
// des Spiels und kommen mit bin/import-game.php dazu.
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
                    'installed' => is_file(Config::get('play_dir') . "/$slug/index.html") && is_file(dirname($file) . '/validate.php') && is_file(dirname($file) . '/gamedata.json'),
                ];
            }
            uasort($games, fn ($a, $b) => [$a['order'], $a['title']] <=> [$b['order'], $b['title']]);
            self::$all = $games;
        }
        return self::$all;
    }

    public static function get(string $slug): array
    {
        return self::all()[$slug] ?? throw new HttpError(404);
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

    // Prüfregel des Spiels aufrufen: clean_stats, level_errors, level_score oder clean_name
    public static function rule(array $game, string $rule, mixed ...$args): mixed
    {
        require_once Config::get('games_dir') . "/{$game['slug']}/validate.php";
        return ("{$game['prefix']}_$rule")(...$args);
    }

    // Spielstand eines Speicherpunkts auf die erlaubten Felder und Wertebereiche bringen.
    // $schema: Feld => [min, max] oder verschachtelt Feld => [Unterfeld => [min, max]]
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

    // Text aus game.php in der aktuellen Sprache: entweder ein Text für alle oder ['de' => …, 'en' => …, 'fr' => …]
    public static function text(array $game, string $key): mixed
    {
        return self::label($game[$key] ?? '');
    }

    public static function label(mixed $value): mixed
    {
        return is_array($value) && isset($value['de']) ? $value[Lang::current()] ?? $value['de'] : $value;
    }

    // Unter diesen Schlüsseln merken sich die Spiele ihre Sprache im Browser
    public static function langKeys(): array
    {
        return array_values(array_filter(array_column(self::all(), 'lang_key')));
    }
}
