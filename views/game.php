<?php
use Portal\{Games, View};
$me = $user['name'] ?? null;
?>
<section class="hero game-hero">
  <svg class="ring" viewBox="0 0 1200 520" aria-hidden="true" preserveAspectRatio="xMidYMid slice"><ellipse cx="960" cy="270" rx="520" ry="120" transform="rotate(-17 960 270)"/></svg>
  <div class="wrap two">
    <div>
      <?php if (!$game['published']): ?><p class="notice" role="status"><?= e($game['stage'] === 'test' ? t('Dieses Spiel ist noch nicht veröffentlicht. Nur Tester und die Verwaltung sehen es, Ergebnisse aus der Testphase kommen in keine öffentliche Bestenliste.') : t('Dieses Spiel ist noch nicht freigeschaltet. Nur Admins sehen es, Ergebnisse von jetzt kommen in keine öffentliche Bestenliste.')) ?></p><?php endif ?>
      <p class="genre"><?= e(Games::text($game, 'genre')) ?></p>
      <h1><?= e($game['title']) ?></h1>
      <p><?= e(Games::text($game, 'description')) ?></p>
      <?php if ($game['installed']): ?><p><a class="btn big" href="/play/<?= e($game['slug']) ?>/"><?= e(t('Spielen')) ?></a></p><?php else: ?><p class="soon"><?= e(t('Bald spielbar')) ?></p><?php endif ?>
    </div>
    <div class="screen"><img src="/assets/games/<?= e($game['slug']) ?>.webp" alt="<?= e(t('Bild aus {game}', ['game' => $game['title']])) ?>" width="1140" height="642"></div>
  </div>
</section>
<section class="wrap boards">
  <div class="scoreboard">
    <h2><?= e(t('Alle Zeiten')) ?></h2>
    <?= View::render('board', ['entries' => $top, 'game' => $game, 'me' => $me, 'empty' => t('Hier steht noch niemand. Der erste Platz ist frei.')]) ?>
  </div>
  <div class="scoreboard">
    <h2><?= e(t('Letzte 24 Stunden')) ?></h2>
    <?= View::render('board', ['entries' => $day, 'game' => $game, 'me' => $me, 'empty' => t('Noch keine Punkte.')]) ?>
  </div>
  <?php if ($continued): ?>
  <div class="scoreboard">
    <h2><?= e(t('Ab späterem Level')) ?></h2>
    <?= View::render('board', ['entries' => $continued, 'game' => $game, 'me' => $me, 'empty' => '']) ?>
  </div>
  <?php endif ?>
</section>
<section class="wrap facts">
    <h2><?= e(t('Gut zu wissen')) ?></h2>
    <ul>
      <?php foreach (Games::text($game, 'facts') as $f): ?><li><?= e($f) ?></li><?php endforeach ?>
      <li><?= e(t('In „Alle Zeiten“ zählt das beste Ergebnis jedes angemeldeten Spielers.')) ?></li>
      <?php if (!empty($game['level_choice'])): ?><li><?= e(t('Mit Konto kannst du ein neues Spiel auf jedem Level beginnen, das du schon geschafft hast.')) ?></li><?php endif ?>
      <?php if (!empty($game['saves']) || !empty($game['level_choice'])): ?><li><?= e(t('Spiele, die nicht auf dem ersten Level beginnen, stehen in einer eigenen Liste.')) ?></li><?php endif ?>
    </ul>
    <?php if ($game['exclusive']): ?>
      <h3><?= e(t('Exklusive Level')) ?></h3>
      <ul><?php foreach ($game['exclusive'] as $title): ?><li><?= e(Games::label($title)) ?><?= $user ? '' : ' ' . e(t('(mit Konto)')) ?></li><?php endforeach ?></ul>
    <?php endif ?>
    <?php if (!$user && Portal\Invites::open()): ?><p><?= t('{link}Konto anlegen{/link}, damit dein Ergebnis stehen bleibt.', ['link' => '<a href="/register">', '/link' => '</a>']) ?></p><?php endif ?>
</section>
