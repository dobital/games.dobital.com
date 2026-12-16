<?php
declare(strict_types=1);

namespace Portal;

// Zwei-Faktor-Anmeldung mit Authenticator-App (TOTP, RFC 6238) und Wiederherstellungscodes
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function newSecret(): string
    {
        $secret = '';
        foreach (str_split(random_bytes(32)) as $byte) {
            $secret .= self::ALPHABET[ord($byte) & 31];
        }
        return $secret;
    }

    public static function code(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $key .= chr((int) bindec($byte));
            }
        }
        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $offset = ord($hash[19]) & 15;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    // Liefert den Zeitschritt des Codes oder null. Eine Abweichung von ±30 Sekunden ist erlaubt,
    // schon benutzte Codes ($lastStep) nicht.
    public static function match(string $secret, string $input, int $lastStep = 0): ?int
    {
        $input = (string) preg_replace('/\s+/', '', $input);
        $now = intdiv(time(), 30);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if ($step > $lastStep && hash_equals(self::code($secret, $step), $input)) {
                return $step;
            }
        }
        return null;
    }

    public static function uri(string $secret, string $email): string
    {
        return 'otpauth://totp/' . rawurlencode('Dobital Games:' . $email) . '?secret=' . $secret . '&issuer=' . rawurlencode('Dobital Games');
    }

    // Prüft App-Code oder Wiederherstellungscode eines Kontos und verbraucht ihn
    public static function verifyUser(array $user, string $input): bool
    {
        $secret = Crypto::decrypt('totp', (string) $user['totp_secret']);
        if ($secret === null) {
            return false;
        }
        $step = self::match($secret, $input, (int) $user['totp_last_step']);
        if ($step !== null) {
            return Db::run('UPDATE users SET totp_last_step = ? WHERE id = ? AND totp_last_step < ?', [$step, $user['id'], $step])->rowCount() === 1;
        }
        $hash = self::recoveryHash($input);
        $codes = json_decode((string) $user['recovery_codes'], true) ?: [];
        if (!in_array($hash, $codes, true)) {
            return false;
        }
        $rest = json_encode(array_values(array_diff($codes, [$hash])));
        return Db::run('UPDATE users SET recovery_codes = ? WHERE id = ? AND recovery_codes = ?', [$rest, $user['id'], $user['recovery_codes']])->rowCount() === 1;
    }

    // Zehn Codes: Klartext zum einmaligen Anzeigen, Hashes für die Datenbank
    public static function newRecoveryCodes(): array
    {
        $plain = [];
        for ($i = 0; $i < 10; $i++) {
            $plain[] = implode('-', str_split(bin2hex(random_bytes(8)), 4));
        }
        return [$plain, array_map(self::recoveryHash(...), $plain)];
    }

    private static function recoveryHash(string $code): string
    {
        return Crypto::mac('recovery', strtolower((string) preg_replace('/[^0-9a-fA-F]/', '', $code)));
    }
}
