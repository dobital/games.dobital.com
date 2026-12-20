<?php
declare(strict_types=1);

namespace Portal;

final class Password
{
    public const MIN = 12; // gilt für neue Passwörter; ältere, kürzere bleiben gültig, bis sie jemand ändert
    private const MAX_BYTES = 72; // Grenze von bcrypt, falls dem Webspace Argon2 fehlt

    private const COMMON = ['1234567890', '0123456789', '0987654321', '12345678910', '123456789012', 'passwort123', 'passwort1234',
        'password123', 'password1234', 'password12', 'qwertzuiop', 'qwertyuiop', '1q2w3e4r5t', '1q2w3e4r5t6z', '1qay2wsx3edc',
        '1qaz2wsx3edc', 'hallo12345', 'hallo123456', 'iloveyou12', 'ichliebedich', 'abcdefghij', 'abcdefghijkl', 'starbugs123',
        'chromachute', 'schatz12345', 'fussball123', 'sommer2025', 'sommer2026', 'administrator', 'willkommen', 'willkommen1',
        'letmein123', 'football123', 'superman123', 'minecraft1', 'minecraft123', 'qwerty12345', 'qwertz12345', 'asdfghjkl1'];

    public static function hash(string $password): string
    {
        return password_hash($password, self::algo());
    }

    private static function algo(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    // Ohne Konto wird gegen einen Platzhalter geprüft, damit die Antwort gleich lange dauert
    public static function verify(string $password, ?string $hash): bool
    {
        static $dummy = null;
        if ($hash === null) {
            $dummy ??= Db::meta('dummy_hash') ?? self::storeDummy();
            password_verify($password, $dummy);
            return false;
        }
        return password_verify($password, $hash);
    }

    private static function storeDummy(): string
    {
        $hash = self::hash(Crypto::token());
        Db::setMeta('dummy_hash', $hash);
        return $hash;
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, self::algo());
    }

    // Fehlertext oder null. $context: Name und E-Mail, die nicht im Passwort stecken sollen
    public static function problem(string $password, array $context = []): ?string
    {
        if ((int) preg_match_all('/./us', $password) < self::MIN) {
            return t('Das Passwort braucht mindestens {n} Zeichen.', ['n' => self::MIN]);
        }
        if (strlen($password) > self::MAX_BYTES) {
            return t('Das Passwort ist zu lang (höchstens {n} Zeichen).', ['n' => self::MAX_BYTES]);
        }
        $lower = strtolower($password);
        $tooSimple = in_array($lower, self::COMMON, true) || count(array_unique(str_split($lower))) < 4;
        foreach ($context as $word) {
            $word = strtolower(explode('@', $word)[0]);
            $tooSimple = $tooSimple || (strlen($word) >= 4 && str_contains($lower, $word) && strlen($lower) - strlen($word) < 6);
        }
        return $tooSimple ? t('Dieses Passwort ist zu leicht zu erraten. Nimm zum Beispiel drei oder vier zufällige Wörter.') : null;
    }
}
