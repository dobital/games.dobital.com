<?php
use Portal\{Games, View};
$saves = (bool) array_filter($games, fn ($g) => !empty($g['saves']));
$levelChoice = (bool) array_filter($games, fn ($g) => !empty($g['level_choice']));
$exclusive = (bool) array_filter($games, fn ($g) => $g['exclusive']);
$hello = t('Hallo, {name}');
?>
<section class="hero">
  <svg class="ring" viewBox="0 0 1200 520" aria-hidden="true" preserveAspectRatio="xMidYMid slice"><ellipse cx="960" cy="270" rx="520" ry="120" transform="rotate(-17 960 270)"/></svg>
  <div class="wrap">
    <?php if ($user): ?>
      <?php [$before, $after] = explode('{name}', $hello) + [1 => '']; ?>
      <p class="greeting" data-greeting data-name="<?= e($user['name']) ?>" data-hello="<?= e($hello) ?>" data-morning="<?= e(t('Guten Morgen, {name}')) ?>" data-evening="<?= e(t('Guten Abend, {name}')) ?>"><?= e($before) ?><span class="arcade"><?= e($user['name']) ?></span><?= e($after) ?></p>
    <?php endif ?>
    <h1><?= e(t('Kostenlose Browserspiele')) ?></h1>
    <p><?= e(t('Kein Download, keine Werbung. Einfach losspielen, am Rechner oder auf dem Handy.')) ?></p>
  </div>
</section>
<section class="wrap shelf" aria-label="<?= e(t('Spiele')) ?>">
  <?php foreach ($games as $slug => $g): ?>
    <article class="cabinet">
      <a class="screen" href="/games/<?= e($slug) ?>"><img src="/assets/games/<?= e($slug) ?>.webp" alt="<?= e(t('Bild aus {game}', ['game' => $g['title']])) ?>" width="1140" height="642"></a>
      <div class="info">
        <h2><a href="/games/<?= e($slug) ?>"><?= e($g['title']) ?></a></h2>
        <p><?= e(Games::text($g, 'tagline')) ?></p>
        <?php if (!$g['published']): ?><p class="hint"><?= e($g['stage'] === 'test' ? t('Noch nicht öffentlich') : t('Nur für Admins sichtbar')) ?></p><?php endif ?>
        <?php if ($g['installed']): ?><a class="btn" href="/play/<?= e($slug) ?>/"><?= e(t('Spielen')) ?></a><?php else: ?><span class="soon"><?= e(t('Bald spielbar')) ?></span><?php endif ?>
      </div>
      <div class="scoreboard">
        <h3><?= e(t('Vorn in den letzten 24 Stunden')) ?></h3>
        <?= View::render('board', ['entries' => $day[$slug], 'game' => $g, 'me' => $user['name'] ?? null, 'empty' => t('Noch keine Punkte. Platz 1 ist frei.')]) ?>
      </div>
    </article>
  <?php endforeach ?>
</section>
<?php if (!$user): ?>
<section class="wrap join">
  <div>
    <h2><?= e(t('Spielen geht ohne Konto. Mit Konto bleibt dein Name stehen.')) ?></h2>
    <p><?= e(t('Als Gast siehst du dein Ergebnis einen Tag lang in der Bestenliste. Mit Konto zählt es dauerhaft.')) ?></p>
    <?php if (Portal\Invites::open()): ?><p><a class="btn" href="/register"><?= e(t('Konto anlegen')) ?></a></p>
    <?php else: ?><p class="hint"><?= e(t('Neue Konten gibt es gerade nur mit Einladung.')) ?></p><?php endif ?>
  </div>
  <ul class="perks">
    <li><strong><?= e(t('Dein fester Spielname')) ?></strong> <?= e(t('Niemand sonst kann ihn verwenden.')) ?></li>
    <li><strong><?= e(t('Dauerhafte Highscores')) ?></strong> <?= e(t('In jedem Spiel zählt dein bestes Ergebnis.')) ?></li>
    <?php if ($levelChoice): ?><li><strong><?= e(t('Levelwahl')) ?></strong> <?= e(t('Neue Spiele auf jedem geschafften Level beginnen.')) ?></li><?php endif ?>
    <?php if ($saves): ?><li><strong><?= e(t('Speicherpunkte')) ?></strong> <?= e(t('Unterbrechen und später weiterspielen.')) ?></li><?php endif ?>
    <?php if ($exclusive): ?><li><strong><?= e(t('Exklusive Level')) ?></strong> <?= e(t('Nur für angemeldete Spieler.')) ?></li><?php endif ?>
    <li><strong><?= e(t('Newsletter, wenn du willst')) ?></strong> <?= e(t('Neue Spiele und Level zuerst erfahren.')) ?></li>
  </ul>
</section>
<?php endif ?>
