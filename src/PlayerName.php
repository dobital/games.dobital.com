<?php
declare(strict_types=1);

namespace Portal;

// Player names: capital letters like on an arcade machine, at most 10 characters (the space the leaderboards
// in the games have), unique and fixed after registration.
final class PlayerName
{
    public const MIN = 3;
    public const MAX = 10;
    public const RULES = '3 bis 10 Zeichen: Buchstaben, Ziffern und Leerzeichen';

    private const RESERVED = ['ADMIN', 'ADMINISTR', 'MODERATOR', 'MOD', 'SUPPORT', 'SYSTEM', 'ROOT', 'STAFF', 'TEAM',
        'DOBITAL', 'GAMES', 'STARBUGS', 'CHROMA', 'GAST', 'GUEST', 'PLAYER', 'PILOT', 'SPIELER', 'BOT', 'NULL', 'ANONYM'];

    // If one of these terms appears in the name, it is rejected. The admin area handles the rest.
    private const BLOCKED = ['HITLER', 'NAZI', 'SIEGHEIL', 'HEILH', 'NIGGER', 'NEGER', 'FOTZE', 'HURE', 'WICHS', 'FICK',
        'ARSCHL', 'SCHLAMPE', 'FUCK', 'CUNT', 'WHORE', 'FAGGOT', 'PENIS', 'VAGINA', 'PORNO', 'KKK'];

    // Normalizes the spelling; null if the name doesn't follow the rules
    public static function clean(string $name): ?string
    {
        $name = strtoupper(strtr(trim($name), ['ä' => 'Ä', 'ö' => 'Ö', 'ü' => 'Ü']));
        $name = preg_replace('/ +/', ' ', $name);
        return preg_match('/^[A-Z0-9ÄÖÜ ]{' . self::MIN . ',' . self::MAX . '}$/u', (string) $name) ? $name : null;
    }

    // Comparison form: confusable characters collapse so nobody appears as "N0VA" next to "NOVA"
    public static function key(string $name): string
    {
        $key = strtr($name, [
            'Ä' => 'A', 'À' => 'A', 'Â' => 'A', 'Æ' => 'AE', 'Ç' => 'C', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Î' => 'I',
            'Ï' => 'I', 'Ö' => 'O', 'Ô' => 'O', 'Œ' => 'OE', 'Ü' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ÿ' => 'Y', 'ß' => 'SS',
            '0' => 'O', '1' => 'I', '3' => 'E', '4' => 'A', '5' => 'S', '7' => 'T', '8' => 'B',
        ]);
        return substr((string) preg_replace('/[^A-Z0-9]/', '', $key), 0, 20);
    }

    public static function isForbidden(string $name): bool
    {
        $key = self::key($name);
        if (strlen($key) < 2) {
            return true;
        }
        foreach (self::RESERVED as $word) {
            if ($key === self::key($word)) {
                return true;
            }
        }
        foreach (self::BLOCKED as $word) {
            if (str_contains($key, self::key($word))) {
                return true;
            }
        }
        return false;
    }

    // Error text or null if the name is available
    public static function problem(string $input): ?string
    {
        $name = self::clean($input);
        if ($name === null) {
            return t('Der Spielname braucht {rules}.', ['rules' => t(self::RULES)]);
        }
        if (self::isForbidden($name) || self::isTaken($name)) {
            return t('„{name}“ ist nicht verfügbar oder einem vorhandenen Namen zu ähnlich.', ['name' => $name]);
        }
        return null;
    }

    public static function isTaken(string $name): bool
    {
        $key = self::key($name);
        return (bool) Db::value('SELECT 1 FROM users WHERE name_key = ?', [$key])
            || (bool) Db::value('SELECT 1 FROM name_holds WHERE name_hash = ? AND until > ?', [Crypto::mac('name', $key), Db::time()]);
    }

    public static function hold(string $name, int $seconds): void
    {
        Db::run('REPLACE INTO name_holds (name_hash, until) VALUES (?, ?)', [Crypto::mac('name', self::key($name)), Db::time($seconds)]);
    }
}
