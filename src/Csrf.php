<?php
declare(strict_types=1);

namespace Portal;

// Schutz vor untergeschobenen Formularen: Das Token im Formular passt nur zum Cookie dieses Browsers.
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

    // Nach An- und Abmeldung: alte Formulare verlieren ihre Gültigkeit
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
