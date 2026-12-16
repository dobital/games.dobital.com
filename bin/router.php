<?php
// Nur für die Entwicklung: php -S localhost:8090 -t public bin/router.php
// Bildet die Regeln aus public/.htaccess nach.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = realpath(__DIR__ . '/../public');
if (str_ends_with($path, '/') && is_file("$root$path/index.html")) {
    $path .= 'index.html';
}
$file = realpath($root . $path);
$api = preg_match('#^/play/[a-z0-9-]+/api/#', $path);
if (!$api && $file && str_starts_with($file, $root . '/') && is_file($file) && !preg_match('/\.(php|htaccess)$/', $file)) {
    $types = ['html' => 'text/html; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'css' => 'text/css; charset=utf-8', 'png' => 'image/png', 'webp' => 'image/webp', 'woff2' => 'font/woff2', 'webmanifest' => 'application/manifest+json', 'json' => 'application/json', 'txt' => 'text/plain; charset=utf-8'];
    header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    if (str_starts_with($path, '/play/')) {
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' data: blob:; connect-src 'self'; worker-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    }
    readfile($file);
    return true;
}
require $root . '/index.php';
