<?php
declare(strict_types=1);

namespace Portal;

// Protection against forged form submissions: the token in the form only matches this browser's cookie.
final class Csrf
{
    public static function token(): string
    {
        $secret = Http::cookie('csrf');
        if (!preg_match('/^[0-9a-f]{64}$/', $secret)) {
            self::rotate();
            $secret = Http::cookie('csrf');
        }
        return Crypto::mac('csrf', $secret);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::token() . '">';
    }

    // After login and logout: old forms lose their validity
    public static function rotate(): void
    {
        Http::setCookie('csrf', Crypto::token());
    }

    public static function check(): void
    {
        $secret = Http::cookie('csrf');
        $ok = $secret !== '' && !Http::isCrossSite() && hash_equals(Crypto::mac('csrf', $secret), Http::post('csrf'));
        if (!$ok) {
            throw new HttpError(403, t('Das Formular ist abgelaufen. Lade die Seite neu und versuche es noch einmal.'));
        }
    }
}
