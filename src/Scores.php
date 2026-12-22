<?php
declare(strict_types=1);

namespace Portal;

// Leaderboards. In the all-time list every player appears with their best result, guests only in the
// list of the last 24 hours. Games that started later, from a save point or at a chosen level, count separately.
final class Scores
{
    public const GUEST_HOURS = 24;

    // Condition for one of the two kinds of results
    private static function kind(bool $continued, string $alias = ''): string
    {
        $a = $alias === '' ? '' : "$alias.";
        return $continued ? "({$a}continues > 0 OR {$a}first_level > 1)" : "{$a}continues = 0 AND {$a}first_level = 1";
    }

    // Results from before the release only count while the game is unpublished, that is only for test players and admins
    private static function released(string $game, string $alias = ''): string
    {
        $a = $alias === '' ? '' : "$alias.";
        return (Games::all()[$game]['published'] ?? true) ? " AND {$a}test = 0" : '';
    }

    public static function top(string $game, int $limit = 10, bool $continued = false): array
    {
        return self::entries(Db::all("SELECT s.id, u.name, 0 AS guest, s.score, s.level, s.victory, s.continues, s.created_at
            FROM scores s
            JOIN users u ON u.id = s.user_id AND u.status = 'active'
            JOIN (SELECT MIN(a.id) AS id FROM scores a
                JOIN (SELECT user_id, MAX(score) AS score FROM scores WHERE game = ? AND user_id IS NOT NULL AND " . self::kind($continued) . self::released($game) . " GROUP BY user_id) b
                  ON b.user_id = a.user_id AND b.score = a.score
                WHERE a.game = ? AND " . self::kind($continued, 'a') . self::released($game, 'a') . " GROUP BY a.user_id) best ON best.id = s.id
            ORDER BY s.score DESC, s.id LIMIT " . $limit, [$game, $game]));
    }

    // Last 24 hours, with guests; here too every name only once
    public static function day(string $game, int $limit = 5): array
    {
        $rows = Db::all("SELECT s.id, COALESCE(u.name, s.guest_name) AS name, s.user_id IS NULL AS guest, s.score, s.level, s.victory, s.continues, s.created_at
            FROM scores s LEFT JOIN users u ON u.id = s.user_id
            WHERE s.game = ? AND " . self::kind(false, 's') . self::released($game, 's') . " AND s.created_at > ? AND (s.user_id IS NULL OR u.status = 'active')
            ORDER BY s.score DESC, s.id LIMIT 500", [$game, Db::time(-86400)]);
        $seen = [];
        foreach ($rows as $row) {
            $seen[$row['guest'] . $row['name']] ??= $row;
        }
        return self::entries(array_slice(array_values($seen), 0, $limit));
    }

    // Rank a result has or would have in the all-time list
    public static function rank(string $game, int $score, bool $continued): int
    {
        return 1 + (int) Db::value("SELECT COUNT(DISTINCT s.user_id) FROM scores s JOIN users u ON u.id = s.user_id AND u.status = 'active'
            WHERE s.game = ? AND " . self::kind($continued, 's') . self::released($game, 's') . " AND s.score > ?", [$game, $score]);
    }

    private static function entries(array $rows): array
    {
        return array_map(fn ($r) => [
            'id' => (int) $r['id'],
            'name' => $r['name'],
            'guest' => (bool) $r['guest'],
            'score' => (int) $r['score'],
            'level' => (int) $r['level'],
            'victory' => (bool) $r['victory'],
            'date' => str_replace(' ', 'T', $r['created_at']) . 'Z',
        ], $rows);
    }
}
