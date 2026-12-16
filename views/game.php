<?php
use Portal\View;
$me = $user['name'] ?? null;
?>
<section class="hero game-hero">
  <svg class="ring" viewBox="0 0 1200 520" aria-hidden="true" preserveAspectRatio="xMidYMid slice"><ellipse cx="960" cy="270" rx="520" ry="120" transform="rotate(-17 960 270)"/></svg>
  <div class="wrap two">
    <div>
      <p class="genre"><?= e($game['genre']) ?></p>
      <h1><?= e($game['title']) ?></h1>
      <p><?= e($game['description']) ?></p>
      <?php if ($game['installed']): ?><p><a class="btn big" href="/play/<?= e($game['slug']) ?>/">Spielen</a></p><?php else: ?><p class="soon">Bald spielbar</p><?php endif ?>
    </div>
    <div class="screen"><img src="/assets/games/<?= e($game['slug']) ?>.webp" alt="Bild aus <?= e($game['title']) ?>" width="1140" height="642"></div>
  </div>
</section>
<section class="wrap boards">
  <div class="scoreboard">
    <h2>Alle Zeiten</h2>
    <?= View::render('board', ['entries' => $top, 'game' => $game, 'me' => $me, 'empty' => 'Hier steht noch niemand. Der erste Platz ist frei.']) ?>
  </div>
  <div class="scoreboard">
    <h2>Letzte 24 Stunden</h2>
    <?= View::render('board', ['entries' => $day, 'game' => $game, 'me' => $me, 'empty' => 'Noch keine Punkte.']) ?>
  </div>
  <?php if ($continued): ?>
  <div class="scoreboard">
    <h2>Mit Speicherpunkten</h2>
    <?= View::render('board', ['entries' => $continued, 'game' => $game, 'me' => $me, 'empty' => '']) ?>
  </div>
  <?php endif ?>
</section>
<section class="wrap facts">
    <h2>Gut zu wissen</h2>
    <ul>
      <?php foreach ($game['facts'] as $f): ?><li><?= e($f) ?></li><?php endforeach ?>
      <li>In „Alle Zeiten“ zählt das beste Ergebnis jedes angemeldeten Spielers.</li>
      <?php if (!empty($game['saves'])): ?><li>Ergebnisse mit geladenem Speicherpunkt stehen in einer eigenen Liste.</li><?php endif ?>
    </ul>
    <?php if ($game['exclusive']): ?>
      <h3>Exklusive Level</h3>
      <ul><?php foreach ($game['exclusive'] as $t): ?><li><?= e($t) ?><?= $user ? '' : ' (mit Konto)' ?></li><?php endforeach ?></ul>
    <?php endif ?>
    <?php if (!$user): ?><p><a href="/registrieren">Konto anlegen</a>, damit dein Ergebnis stehen bleibt.</p><?php endif ?>
</section>
