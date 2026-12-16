<?php use Portal\{Config, Csrf, Session}; ?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ? "$title – Dobital Games" : 'Dobital Games – Browser-Spiele') ?></title>
  <meta name="description" content="Selbst entwickelte Browser-Spiele. Kostenlos, ohne Werbung, ohne Installation.">
  <meta name="theme-color" content="#0062c4">
  <link rel="icon" href="/assets/icon-64.png">
  <link rel="apple-touch-icon" href="/assets/icon-180.png">
  <link rel="preload" href="/assets/fonts/exo2.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/app.css?v=<?= filemtime(PORTAL_ROOT . '/public/assets/app.css') ?>">
  <script src="/assets/app.js?v=<?= filemtime(PORTAL_ROOT . '/public/assets/app.js') ?>" defer></script>
</head>
<body>
<a class="skip" href="#inhalt">Zum Inhalt</a>
<header class="top">
  <div class="wrap">
    <a class="brand" href="/"><img src="/assets/dobital.png" alt="Dobital" width="171" height="24"><span>Games</span></a>
    <nav aria-label="Hauptmenü">
      <?php if ($user): ?>
        <?php if (Session::isAdmin()): ?><a href="/admin">Verwaltung</a><?php endif ?>
        <a class="player" href="/konto"><?= e($user['name']) ?></a>
        <form method="post" action="/abmelden"><?= Csrf::field() ?><button class="link">Abmelden</button></form>
      <?php else: ?>
        <a href="/anmelden">Anmelden</a>
        <a class="btn small" href="/registrieren">Konto anlegen</a>
      <?php endif ?>
    </nav>
  </div>
</header>
<main id="inhalt"><?= $content ?></main>
<footer class="bottom">
  <div class="wrap">
    <p>Spiele von <a href="https://dobital.com">Dobital</a></p>
    <p><a href="<?= e(Config::get('imprint_url')) ?>">Impressum</a> <a href="/datenschutz">Datenschutz</a></p>
  </div>
</footer>
</body>
</html>
