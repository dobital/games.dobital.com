<?php
declare(strict_types=1);

namespace Portal;

// The playable files under /play/<slug>/. They go through PHP rather than straight from the web server, so a
// game that isn't released for the visitor stays hidden: its files only go to those who may see it, everyone else
// gets the same 404 as for a game that does not exist. PHP files in these folders never run and never go out.
final class PlayFiles
{
    // Games: own scripts, images from memory (Phaser), no third-party servers
    private const CSP = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' data: blob:; connect-src 'self'; worker-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'";

    private const TYPES = [
        'html' => 'text/html; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'mjs' => 'text/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8', 'json' => 'application/json', 'map' => 'application/json', 'webmanifest' => 'application/manifest+json',
        'txt' => 'text/plain; charset=utf-8', 'xml' => 'application/xml', 'wasm' => 'application/wasm',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
        'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4', 'mp4' => 'video/mp4', 'webm' => 'video/webm',
    ];

    public static function serve(string $slug): Response
    {
        $game = Games::visible()[$slug] ?? throw new HttpError(404);
        if (Http::method() !== 'GET' && Http::method() !== 'HEAD') {
            throw new HttpError(405);
        }
        // Path as requested, with its trailing slash: the games load their files relative to it
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $rel = substr($path, strlen("/play/$slug"));
        if ($rel === '') {
            return self::slash("/play/$slug/");
        }
        // No hidden files, no way up, nothing odd
        if (preg_match('#/\.|\\\\|\x00#', $rel)) {
            throw new HttpError(404);
        }
        $root = realpath(Config::get('play_dir') . "/$slug");
        $file = $root ? realpath($root . (str_ends_with($rel, '/') ? $rel . 'index.html' : $rel)) : false;
        if ($file && is_dir($file) && is_file("$file/index.html")) {
            return self::slash($path . '/');
        }
        if (!$file || !str_starts_with($file, $root . '/') || !is_file($file) || preg_match('/\.(php\d?|phtml|phar)$/i', $file)) {
            throw new HttpError(404);
        }
        $type = self::TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        $mtime = (int) filemtime($file);
        $etag = '"' . dechex($mtime) . '-' . dechex((int) filesize($file)) . '"';
        $headers = [
            'Content-Type' => $type,
            // Always ask whether the file changed, so a new import is there at once. Unpublished: no shared caches.
            'Cache-Control' => $game['published'] ? 'no-cache' : 'private, no-cache',
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $mtime) . ' GMT',
            'Content-Security-Policy' => self::CSP,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];
        $since = strtotime((string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? ''));
        $match = $_SERVER['HTTP_IF_NONE_MATCH'] ?? null;
        if ($match !== null ? in_array($etag, array_map('trim', explode(',', $match)), true) : $since !== false && $since >= $mtime) {
            return new Response('', 304, $headers);
        }
        return new Response((string) file_get_contents($file), 200, $headers);
    }

    private static function slash(string $path): Response
    {
        $query = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
        return new Response('', 301, ['Location' => Config::url(implode('/', array_map('rawurlencode', explode('/', $path))) . ($query !== '' ? "?$query" : ''))]);
    }
}
