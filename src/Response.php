<?php
declare(strict_types=1);

namespace Portal;

use RuntimeException;

final class Response
{
    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = ['Content-Type' => 'text/html; charset=utf-8'],
    ) {
    }

    public static function view(string $view, array $data = [], int $status = 200): self
    {
        return new self(View::page($view, $data), $status);
    }

    // Einfache Hinweisseite: Überschrift, Text, optional ein Link
    public static function message(string $title, string $text, ?array $link = null, int $status = 200): self
    {
        return self::view('message', ['title' => $title, 'text' => $text, 'link' => $link], $status);
    }

    public static function redirect(string $path): self
    {
        return new self('', 303, ['Location' => Config::url($path)]);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self((string) json_encode($data, JSON_UNESCAPED_UNICODE), $status, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public function send(): void
    {
        http_response_code($this->status);
        $headers = $this->headers + [
            'Cache-Control' => 'no-store',
            'Content-Security-Policy' => "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; manifest-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];
        try {
            if (Config::isHttps()) {
                $headers['Strict-Transport-Security'] = 'max-age=31536000';
            }
        } catch (RuntimeException) {
            // Auch die Fehlerseite bei fehlender Konfiguration muss rausgehen
        }
        header_remove('X-Powered-By');
        foreach ($headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}
