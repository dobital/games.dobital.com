<?php
use Portal\{Config, Csrf, Games, Icons, Lang, Session};
$lang = Lang::current();
$asset = fn (string $file): string => "/assets/$file?v=" . filemtime(PORTAL_ROOT . "/public/assets/$file");
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ? "$title – Dobital Games" : t('Dobital Games – Browser-Spiele')) ?></title>
  <meta name="description" content="<?= e(t('Selbst entwickelte Browser-Spiele. Kostenlos, ohne Werbung, ohne Installation.')) ?>">
  <meta name="theme-color" content="#0062c4">
  <link rel="icon" href="/assets/icon-64.png">
  <link rel="apple-touch-icon" href="/assets/icon-180.png">
  <link rel="preload" href="/assets/fonts/exo2.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $asset('app.css') ?>">
  <script src="<?= $asset('theme.js') ?>"></script>
  <script src="<?= $asset('app.js') ?>" defer></script>
</head>
<body data-show-password="<?= e(t('Passwort anzeigen')) ?>" data-hide-password="<?= e(t('Passwort verbergen')) ?>">
<a class="skip" href="#inhalt"><?= e(t('Zum Inhalt')) ?></a>
<header class="top">
  <div class="wrap">
    <a class="brand" href="/"><img src="/assets/dobital.png" alt="Dobital" width="171" height="24"><span>Games</span></a>
    <nav aria-label="<?= e(t('Hauptmenü')) ?>">
      <details class="lang" data-lang-menu data-game-keys="<?= e(json_encode(Games::langKeys())) ?>">
        <summary class="icon" title="<?= e(t('Sprache')) ?>" aria-label="<?= e(t('Sprache: {lang}', ['lang' => Lang::NAMES[$lang]])) ?>"><?= Icons::flag($lang) ?></summary>
        <ul>
          <?php foreach (Lang::NAMES as $code => $label): ?>
            <li><a href="<?= e(Lang::switchUrl($code)) ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" data-lang="<?= $code ?>"<?= $code === $lang ? ' aria-current="true"' : '' ?>><?= Icons::flag($code) ?><?= e($label) ?></a></li>
          <?php endforeach ?>
        </ul>
      </details>
      <button class="icon" type="button" data-theme-toggle data-to-dark="<?= e(t('Dunkles Design')) ?>" data-to-light="<?= e(t('Helles Design')) ?>" hidden><?= Icons::svg('moon', 'to-dark') . Icons::svg('sun', 'to-light') ?></button>
      <?php if ($user): ?>
        <?php if (Session::isAdmin()): ?><a class="icon" href="/admin" title="<?= e(t('Verwaltung')) ?>" aria-label="<?= e(t('Verwaltung')) ?>"><?= Icons::svg('gear') ?></a><?php endif ?>
        <a class="icon" href="/konto" title="<?= e(t('Dein Konto: {name}', ['name' => $user['name']])) ?>" aria-label="<?= e(t('Dein Konto: {name}', ['name' => $user['name']])) ?>"><?= Icons::svg('user') ?></a>
        <form method="post" action="/abmelden"><?= Csrf::field() ?><button class="icon" title="<?= e(t('Abmelden')) ?>" aria-label="<?= e(t('Abmelden')) ?>"><?= Icons::svg('logout') ?></button></form>
      <?php else: ?>
        <a class="icon" href="/anmelden" title="<?= e(t('Anmelden')) ?>" aria-label="<?= e(t('Anmelden')) ?>"><?= Icons::svg('login') ?></a>
        <?php if (Portal\Invites::open()): ?><a class="btn small" href="/registrieren"><?= e(t('Konto anlegen')) ?></a><?php endif ?>
      <?php endif ?>
    </nav>
  </div>
</header>
<main id="inhalt"><?= $content ?></main>
<footer class="bottom">
  <div class="wrap">
    <p><?= e(t('Spiele von')) ?> <a href="https://dobital.com">Dobital</a></p>
    <p><a href="<?= e(Config::get('imprint_url')) ?>"><?= e(t('Impressum')) ?></a> <a href="/datenschutz"><?= e(t('Datenschutz')) ?></a></p>
  </div>
</footer>
</body>
</html>
