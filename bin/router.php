<?php
// Development only: php -S localhost:8090 -t public bin/router.php
// Mirrors the rules from public/.htaccess: the games (/play/…) always go through index.php.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = realpath(__DIR__ . '/../public');
if (str_ends_with($path, '/') && is_file("$root$path/index.html")) {
    $path .= 'index.html';
}
$file = realpath($root . $path);
$play = preg_match('#^/play(/|$)#', $path);
if (!$play && $file && str_starts_with($file, $root . '/') && is_file($file) && !preg_match('/\.(php|htaccess)$/', $file)) {
    $types = ['html' => 'text/html; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'css' => 'text/css; charset=utf-8', 'png' => 'image/png', 'webp' => 'image/webp', 'woff2' => 'font/woff2', 'webmanifest' => 'application/manifest+json', 'json' => 'application/json', 'txt' => 'text/plain; charset=utf-8'];
    header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    return true;
}
require $root . '/index.php';
