<?php
// Übernimmt den fertigen Build eines Spiels ins Portal:
//   php bin/import-game.php chroma-chute ../chroma-chute/dist
// Die spielbaren Dateien landen in public/play/<kürzel>, Prüfregeln und Spieldaten in games/<kürzel>.
// Die PHP-API des Spiels selbst wird nicht übernommen, ihre Aufgabe hat src/GameApi.php.
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

[$slug, $dist] = [$argv[1] ?? '', rtrim($argv[2] ?? '', '/')];
if (!preg_match('/^[a-z0-9-]+$/', $slug) || $dist === '') {
    stop('Aufruf: php bin/import-game.php <kürzel> <Pfad zum dist-Ordner>');
}
$meta = PORTAL_ROOT . "/games/$slug";
if (!is_file("$meta/game.php")) {
    stop("games/$slug/game.php fehlt. Lege zuerst die Angaben zum Spiel an (Vorlage: ein vorhandenes Spiel).");
}
foreach (['index.html', 'api/lib/validate.php', 'api/gamedata.json'] as $needed) {
    is_file("$dist/$needed") || stop("$dist/$needed fehlt. Wurde das Spiel gebaut (npm run build)?");
}
if (!is_array(json_decode((string) file_get_contents("$dist/api/gamedata.json"), true))) {
    stop('gamedata.json ist kein gültiges JSON.');
}
$prefix = (require "$meta/game.php")['prefix'];
require "$dist/api/lib/validate.php";
foreach (['clean_stats', 'level_errors', 'level_score', 'clean_name'] as $rule) {
    function_exists("{$prefix}_$rule") || stop("validate.php enthält keine Funktion {$prefix}_$rule");
}

$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dist, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($dist) + 1));
    if (str_starts_with($rel, 'api/')) {
        continue;
    }
    // Im öffentlichen Ordner hat nur das Portal selbst PHP
    if (preg_match('/\.(php\d?|phtml|phar|htaccess)$/i', $rel)) {
        stop("Unerwartete Datei im Build: $rel");
    }
    $files[] = $rel;
}

$target = PORTAL_ROOT . "/public/play/$slug";
if (is_dir($target)) {
    $old = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($old as $file) {
        $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
}
foreach ($files as $rel) {
    $to = "$target/$rel";
    is_dir(dirname($to)) || mkdir(dirname($to), 0775, true);
    copy("$dist/$rel", $to) || stop("Kopieren fehlgeschlagen: $rel");
}
copy("$dist/api/lib/validate.php", "$meta/validate.php");
copy("$dist/api/gamedata.json", "$meta/gamedata.json");
echo "$slug: " . count($files) . " Dateien nach public/play/$slug übernommen, Prüfregeln und Spieldaten nach games/$slug.\n";
