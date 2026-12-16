<?php
function ts_clean_stats($stats, array $data): ?array
{
    $ok = is_array($stats) && is_int($stats['level'] ?? null) && is_int($stats['hits'] ?? null) && $stats['hits'] >= 0;
    return $ok ? ['level' => $stats['level'], 'hits' => $stats['hits']] : null;
}
function ts_level_errors(array $s, array $data, float $seconds, bool $partial, float $factor): array
{
    return array_merge($s['hits'] > $data['maxHits'] ? ['hits'] : [], !$partial && $seconds < $data['minSeconds'] * $factor ? ['time'] : []);
}
function ts_level_score(array $s, array $data, bool $cleared): int
{
    return $s['hits'] * 100 + ($cleared ? 1000 : 0);
}
function ts_clean_name($name): ?string
{
    return is_string($name) && preg_match('/^[A-Z0-9ÄÖÜ ]{1,12}$/u', $name) ? $name : null;
}
