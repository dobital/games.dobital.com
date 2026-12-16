<?php
use Portal\View;
$saves = (bool) array_filter($games, fn ($g) => !empty($g['saves']));
$exclusive = (bool) array_filter($games, fn ($g) => $g['exclusive']);
?>
<section class="hero">
  <svg class="ring" viewBox="0 0 1200 520" aria-hidden="true" preserveAspectRatio="xMidYMid slice"><ellipse cx="960" cy="270" rx="520" ry="120" transform="rotate(-17 960 270)"/></svg>
  <div class="wrap">
    <h1>Selbst gebaute Spiele, direkt im Browser.</h1>
    <p>Kein Download, keine Werbung. Einfach losspielen, am Rechner oder auf dem Handy.</p>
  </div>
</section>
<section class="wrap shelf" aria-label="Spiele">
  <?php foreach ($games as $slug => $g): ?>
    <article class="cabinet">
      <a class="screen" href="/spiele/<?= e($slug) ?>"><img src="/assets/games/<?= e($slug) ?>.webp" alt="Bild aus <?= e($g['title']) ?>" width="1140" height="642"></a>
      <div class="info">
        <h2><a href="/spiele/<?= e($slug) ?>"><?= e($g['title']) ?></a></h2>
        <p><?= e($g['tagline']) ?></p>
        <?php if ($g['installed']): ?><a class="btn" href="/play/<?= e($slug) ?>/">Spielen</a><?php else: ?><span class="soon">Bald spielbar</span><?php endif ?>
      </div>
      <div class="scoreboard">
        <h3>Vorn in den letzten 24 Stunden</h3>
        <?= View::render('board', ['entries' => $day[$slug], 'game' => $g, 'me' => $user['name'] ?? null, 'empty' => 'Noch keine Punkte. Platz 1 ist frei.']) ?>
      </div>
    </article>
  <?php endforeach ?>
</section>
<?php if (!$user): ?>
<section class="wrap join">
  <div>
    <h2>Spielen geht ohne Konto. Mit Konto bleibt dein Name stehen.</h2>
    <p>Als Gast siehst du dein Ergebnis einen Tag lang in der Bestenliste. Mit Konto zählt es dauerhaft.</p>
    <p><a class="btn" href="/registrieren">Konto anlegen</a></p>
  </div>
  <ul class="perks">
    <li><strong>Dein fester Spielname</strong> Niemand sonst kann ihn verwenden.</li>
    <li><strong>Dauerhafte Highscores</strong> In jedem Spiel zählt dein bestes Ergebnis.</li>
    <?php if ($saves): ?><li><strong>Speicherpunkte</strong> Unterbrechen und später weiterspielen.</li><?php endif ?>
    <?php if ($exclusive): ?><li><strong>Exklusive Level</strong> Nur für angemeldete Spieler.</li><?php endif ?>
    <li><strong>Newsletter, wenn du willst</strong> Neue Spiele und Level zuerst erfahren.</li>
  </ul>
</section>
<?php endif ?>
