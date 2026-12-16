<?php
// Cronjob, alle 5 Minuten: */5 * * * * php /pfad/zu/games.dobital.com/bin/cron.php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if (PHP_SAPI === 'cli') {
    echo Portal\Cron::run(), "\n";
}
