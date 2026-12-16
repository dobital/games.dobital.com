<?php
declare(strict_types=1);

namespace Portal;

use RuntimeException;

final class Config
{
    private static ?array $data = null;

    private static function load(): array
    {
        if (self::$data === null) {
            // PORTAL_CONFIG: andere Konfigurationsdatei, z. B. für Tests
            $file = getenv('PORTAL_CONFIG') ?: PORTAL_ROOT . '/config/config.php';
            if (!is_file($file)) {
                throw new RuntimeException('config/config.php fehlt (Vorlage: config/config.sample.php)');
            }
            $data = require $file;
            if (!preg_match('/^[0-9a-f]{64}$/', (string) ($data['app_key'] ?? ''))) {
                throw new RuntimeException('app_key in config.php muss aus 64 Hex-Zeichen bestehen');
            }
            self::$data = $data + [
                'games_dir' => PORTAL_ROOT . '/games',
                'play_dir' => PORTAL_ROOT . '/public/play',
                'var_dir' => PORTAL_ROOT . '/var',
                'newsletter_batch' => 50,
                'cron_key' => '',
                'admin_emails' => [],
                'imprint_url' => 'https://dobital.com/impressum.html',
                'game_time_scale' => 1.0, // nur für Tests: gemessene Spielzeit × Faktor
                'runs_per_hour' => 30,
            ];
        }
        return self::$data;
    }

    // Punkt trennt Ebenen: Config::get('mail.from')
    public static function get(string $path, mixed $default = null): mixed
    {
        $value = self::load();
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return $default;
            }
            $value = $value[$key];
        }
        return $value;
    }

    public static function url(string $path = ''): string
    {
        return rtrim((string) self::get('base_url'), '/') . $path;
    }

    public static function isHttps(): bool
    {
        return str_starts_with((string) self::get('base_url'), 'https://');
    }
}
