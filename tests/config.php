<?php
// Konfiguration der Tests. Zugang zur Testdatenbank über Umgebungsvariablen, siehe README.
return [
    'base_url' => 'http://localhost:' . (getenv('PORTAL_TEST_PORT') ?: '8099'),
    'app_key' => str_repeat('ab', 32),
    'db' => [
        'dsn' => getenv('PORTAL_TEST_DSN') ?: 'mysql:host=127.0.0.1;dbname=games_test;charset=utf8mb4',
        'user' => getenv('PORTAL_TEST_USER') ?: 'games',
        'password' => getenv('PORTAL_TEST_PASS') ?: 'games',
    ],
    'mail' => ['transport' => 'log', 'from' => 'games@example.com', 'from_name' => 'Dobital Games', 'reply_to' => 'info@example.com'],
    'admin_emails' => ['chef@example.com'],
    'newsletter_batch' => 2,
    'cron_key' => 'cron-schluessel-fuer-tests',
    'games_dir' => __DIR__ . '/fixtures/games',
    'play_dir' => __DIR__ . '/fixtures/play',
    'var_dir' => sys_get_temp_dir() . '/portal-test-' . (function_exists('posix_getuid') ? posix_getuid() : 0),
    'runs_per_hour' => 1000,
];
