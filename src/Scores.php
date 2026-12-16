<?php
declare(strict_types=1);

namespace Portal;

// Bestenlisten. In der Liste aller Zeiten steht jeder Spieler mit seinem besten Ergebnis, Gäste nur in der
// Liste der letzten 24 Stunden. Ergebnisse mit geladenem Speicherpunkt (continues > 0) zählen getrennt.
final class Scores
{
    public const GUEST_HOURS = 24;

    public static function top(string $game, int $limit = 10, bool $continued = false): array
    {
        $op = $continued ? '>' : '=';
        return self::entries(Db::all("SELECT s.id, u.name, 0 AS guest, s.score, s.level, s.victory, s.continues, s.created_at
            FROM scores s
            JOIN users u ON u.id = s.user_id AND u.status = 'active'
            JOIN (SELECT MIN(a.id) AS id FROM scores a
                JOIN (SELECT user_id, MAX(score) AS score FROM scores WHERE game = ? AND user_id IS NOT NULL AND continues $op 0 GROUP BY user_id) b
                  ON b.user_id = a.user_id AND b.score = a.score
                WHERE a.game = ? AND a.continues $op 0 GROUP BY a.user_id) best ON best.id = s.id
            ORDER BY s.score DESC, s.id LIMIT " . $limit, [$game, $game]));
    }

    // Letzte 24 Stunden, mit Gästen; auch hier jeder Name nur einmal
    public static function day(string $game, int $limit = 5): array
    {
        $rows = Db::all("SELECT s.id, COALESCE(u.name, s.guest_name) AS name, s.user_id IS NULL AS guest, s.score, s.level, s.victory, s.continues, s.created_at
            FROM scores s LEFT JOIN users u ON u.id = s.user_id
            WHERE s.game = ? AND s.continues = 0 AND s.created_at > ? AND (s.user_id IS NULL OR u.status = 'active')
            ORDER BY s.score DESC, s.id LIMIT 500", [$game, Db::time(-86400)]);
        $seen = [];
        foreach ($rows as $row) {
            $seen[$row['guest'] . $row['name']] ??= $row;
        }
        return self::entries(array_slice(array_values($seen), 0, $limit));
    }

    // Platz, den ein Ergebnis in der Liste aller Zeiten hat oder hätte
    public static function rank(string $game, int $score, bool $continued): int
    {
        $op = $continued ? '>' : '=';
        return 1 + (int) Db::value("SELECT COUNT(DISTINCT s.user_id) FROM scores s JOIN users u ON u.id = s.user_id AND u.status = 'active'
            WHERE s.game = ? AND s.continues $op 0 AND s.score > ?", [$game, $score]);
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
