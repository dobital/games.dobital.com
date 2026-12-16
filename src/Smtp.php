<?php
declare(strict_types=1);

namespace Portal;

use RuntimeException;

// Kleiner SMTP-Client: immer verschlüsselt, Zertifikat wird geprüft. Die Verbindung bleibt für weitere
// E-Mails desselben Durchlaufs offen.
final class Smtp
{
    /** @var resource|null */
    private static $conn = null;

    public static function send(array $c, string $from, string $to, string $message): void
    {
        try {
            if (self::$conn === null) {
                self::connect($c);
            }
            self::command("MAIL FROM:<$from>", 250);
            self::command("RCPT TO:<$to>", 250);
            self::command('DATA', 354);
            $message = (string) preg_replace('/^\./m', '..', $message);
            self::command(rtrim($message, "\r\n") . "\r\n.", 250);
        } catch (RuntimeException $e) {
            self::close();
            throw $e;
        }
    }

    public static function close(): void
    {
        if (self::$conn !== null) {
            @fwrite(self::$conn, "QUIT\r\n");
            @fclose(self::$conn);
            self::$conn = null;
        }
    }

    private static function connect(array $c): void
    {
        $tls = ($c['secure'] ?? 'starttls') === 'ssl';
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $c['host'], 'SNI_enabled' => true]]);
        $conn = @stream_socket_client(($tls ? 'ssl' : 'tcp') . "://{$c['host']}:{$c['port']}", $errno, $error, 15, STREAM_CLIENT_CONNECT, $context);
        if ($conn === false) {
            throw new RuntimeException("SMTP-Verbindung fehlgeschlagen: $error");
        }
        stream_set_timeout($conn, 20);
        self::$conn = $conn;
        $name = (string) parse_url(Config::url(), PHP_URL_HOST);
        self::expect(220);
        self::command("EHLO $name", 250);
        if (!$tls) {
            self::command('STARTTLS', 220);
            if (@stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT) !== true) {
                throw new RuntimeException('SMTP: Verschlüsselung (STARTTLS) fehlgeschlagen');
            }
            self::command("EHLO $name", 250);
        }
        if (($c['user'] ?? '') !== '') {
            self::command('AUTH LOGIN', 334);
            self::command(base64_encode($c['user']), 334);
            self::command(base64_encode($c['password']), 235);
        }
    }

    private static function command(string $line, int $expected): void
    {
        $data = $line . "\r\n";
        while ($data !== '') {
            $n = @fwrite(self::$conn, $data);
            if ($n === false || $n === 0) {
                throw new RuntimeException('SMTP: Verbindung abgebrochen');
            }
            $data = substr($data, $n);
        }
        self::expect($expected);
    }

    private static function expect(int $expected): void
    {
        do {
            $line = fgets(self::$conn, 2048);
            if ($line === false) {
                throw new RuntimeException('SMTP: keine Antwort');
            }
        } while (($line[3] ?? '') === '-');
        if ((int) substr($line, 0, 3) !== $expected) {
            throw new RuntimeException('SMTP: ' . trim($line));
        }
    }
}
