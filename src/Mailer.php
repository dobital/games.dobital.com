<?php
declare(strict_types=1);

namespace Portal;

use RuntimeException;

// Baut E-Mails (Text und HTML) und übergibt sie an SMTP, mail() oder – zur Entwicklung – an var/mail.
final class Mailer
{
    // $blocks: Absätze als Text; ['button' => Beschriftung, 'url' => Ziel] ergibt einen Knopf
    public static function compose(string $subject, array $blocks): array
    {
        $text = [];
        $html = '';
        foreach ($blocks as $b) {
            if (is_array($b)) {
                $text[] = $b['button'] . ":\n" . $b['url'];
                $html .= '<p style="margin:24px 0"><a href="' . e($b['url']) . '" style="background:#ffc629;color:#0b1f3a;padding:13px 22px;border-radius:8px;font-weight:700;text-decoration:none;display:inline-block">' . e($b['button']) . '</a></p>'
                    . '<p style="font-size:13px;color:#51627a;word-break:break-all">' . e(t('Falls der Knopf nicht geht:')) . ' ' . e($b['url']) . '</p>';
            } else {
                $text[] = $b;
                $html .= '<p style="margin:0 0 16px">' . nl2br(e($b)) . '</p>';
            }
        }
        return ['subject' => $subject, 'text' => implode("\n\n", $text) . self::textFooter(), 'html' => self::frame($html)];
    }

    // Fuß des Textteils, in der Sprache der E-Mail
    public static function textFooter(): string
    {
        return "\n\n-- \nDobital Games\n" . Config::url() . "\n" . t('Impressum') . ': ' . Config::get('imprint_url') . "\n";
    }

    // Gemeinsamer Rahmen; $footer ist fertiges HTML
    public static function frame(string $html, string $footer = ''): string
    {
        $imprint = e((string) Config::get('imprint_url'));
        return '<!doctype html><html lang="' . Lang::current() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>'
            . '<body style="margin:0;background:#e9f2fb;color:#0b1f3a;font:16px/1.55 \'Segoe UI\',system-ui,sans-serif">'
            . '<div style="max-width:580px;margin:0 auto;padding:28px 16px">'
            . '<p style="margin:0 0 14px;font-weight:800;font-size:18px;color:#0062c4">Dobital Games</p>'
            . '<div style="background:#fff;border-radius:12px;padding:26px">' . $html . '</div>'
            . '<div style="font-size:13px;color:#51627a;padding:16px 4px">' . $footer . '<p style="margin:0">Dobital Games · <a href="' . $imprint . '" style="color:#51627a">' . e(t('Impressum')) . '</a></p></div>'
            . '</div></body></html>';
    }

    public static function send(string $to, array $mail): void
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('ungültige Empfängeradresse');
        }
        $from = (string) Config::get('mail.from');
        $boundary = 'b' . bin2hex(random_bytes(12));
        $domain = substr((string) strrchr($from, '@'), 1);
        $headers = [
            'Date' => gmdate('D, d M Y H:i:s') . ' +0000',
            'From' => self::word((string) Config::get('mail.from_name')) . " <$from>",
            'To' => $to,
            'Subject' => self::word($mail['subject']),
            'Message-ID' => '<' . bin2hex(random_bytes(16)) . "@$domain>",
            'MIME-Version' => '1.0',
            'Content-Type' => "multipart/alternative; boundary=\"$boundary\"",
            'Auto-Submitted' => 'auto-generated',
        ];
        if ($replyTo = Config::get('mail.reply_to')) {
            $headers['Reply-To'] = (string) $replyTo;
        }
        $headers = ($mail['headers'] ?? []) + $headers;
        $body = '';
        foreach (['text/plain' => $mail['text'], 'text/html' => $mail['html']] as $type => $part) {
            $body .= "--$boundary\r\nContent-Type: $type; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($part)) . "\r\n";
        }
        $body .= "--$boundary--\r\n";
        // Zeilenumbrüche in Kopfzeilen würden weitere Kopfzeilen einschleusen
        $headers = array_map(fn ($v) => (string) preg_replace('/[\r\n]+/', ' ', $v), $headers);

        match (Config::get('mail.transport')) {
            'smtp' => Smtp::send((array) Config::get('mail.smtp'), $from, $to, self::lines($headers) . "\r\n\r\n" . $body),
            'mail' => self::viaMail($from, $to, $headers, $body),
            'log' => self::viaLog($headers, $body),
            default => throw new RuntimeException('mail.transport in config.php ist ungültig'),
        };
    }

    private static function word(string $s): string
    {
        $s = (string) preg_replace('/[\r\n]+/', ' ', $s);
        return preg_match('/^[A-Za-z0-9 ]*$/', $s) ? $s : '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    private static function lines(array $headers): string
    {
        return implode("\r\n", array_map(fn ($k, $v) => "$k: $v", array_keys($headers), $headers));
    }

    private static function viaMail(string $from, string $to, array $headers, string $body): void
    {
        $subject = $headers['Subject'];
        unset($headers['Subject'], $headers['To']);
        if (!mail($to, $subject, $body, self::lines($headers), '-f' . $from)) {
            throw new RuntimeException('mail() hat die Nachricht nicht angenommen');
        }
    }

    private static function viaLog(array $headers, string $body): void
    {
        $dir = Config::get('var_dir') . '/mail';
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        file_put_contents(sprintf('%s/%.6f-%s.eml', $dir, microtime(true), bin2hex(random_bytes(3))), self::lines($headers) . "\r\n\r\n" . $body);
    }
}
