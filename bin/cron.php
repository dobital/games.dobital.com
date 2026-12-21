<?php
// Cron job, every 5 minutes: */5 * * * * php /path/to/games.dobital.com/bin/cron.php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if (PHP_SAPI === 'cli') {
    echo Portal\Cron::run(), "\n";
}
