<?php use Portal\{Csrf, View};
// Text for one release step: since when, from when, or not planned
$when = fn (?string $at): string => $at === null ? 'nicht geplant' : ($at <= $now ? 'seit ' : 'ab ') . View::date($at, 'd.m.Y H:i') . ' Uhr';
$order = array_flip(array_keys($stages));
?>
<div class="wrap admin">
  <h1>Spiele</h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <p>Admins sehen jedes Spiel. Freigeschaltet wird in Stufen: erst für Tester, dann für alle, auch für Gäste. Mit einem Zeitpunkt in der Zukunft schaltet das Portal die Stufe von selbst frei. Alle Zeiten sind deutsche Zeit.</p>
  <?php foreach ($games as $slug => $g): ?>
    <section class="release" id="g-<?= e($slug) ?>">
      <div class="release-head">
        <h2><?= e($g['title']) ?></h2>
        <span class="state stage-<?= $g['stage'] ?>">sichtbar für: <?= $stages[$g['stage']] ?></span>
        <?php if (!$g['installed']): ?><span class="state warn">nicht importiert</span><?php endif ?>
      </div>
      <ol class="steps" aria-label="Stufen">
        <?php foreach (['admin' => 'immer', 'test' => $when($g['test_from']), 'public' => $when($g['public_at'])] as $stage => $text): ?>
          <li class="<?= $order[$stage] <= $order[$g['stage']] ? 'done' : '' ?><?= $stage === $g['stage'] ? ' on' : '' ?>"<?= $stage === $g['stage'] ? ' aria-current="step"' : '' ?>><strong><?= $stages[$stage] ?></strong><span><?= $text ?></span></li>
        <?php endforeach ?>
      </ol>
      <?php if ($g['next']): ?><p class="hint">Nächste Änderung: am <?= View::date($g['next']['at'], 'd.m.Y \u\m H:i') ?> Uhr für <?= $g['next']['stage'] === 'public' ? 'alle' : 'Tester' ?>.</p><?php endif ?>

      <form class="schedule" method="post" action="/admin/games/<?= e($slug) ?>"><?= Csrf::field() ?><input type="hidden" name="action" value="schedule">
        <div><label for="t-<?= e($slug) ?>">Für Tester ab</label><input id="t-<?= e($slug) ?>" name="test_at" type="datetime-local" value="<?= View::dateInput($g['test_at']) ?>"></div>
        <div><label for="p-<?= e($slug) ?>">Für alle ab</label><input id="p-<?= e($slug) ?>" name="public_at" type="datetime-local" value="<?= View::dateInput($g['public_at']) ?>"></div>
        <button class="btn plain">Zeitplan speichern</button>
      </form>
      <p class="hint">Ein leeres Feld heißt: diese Stufe ist nicht geplant.</p>

      <div class="release-actions">
        <?php if ($g['stage'] !== 'test'): ?>
          <form method="post" action="/admin/games/<?= e($slug) ?>"><?= Csrf::field() ?><button class="btn plain" name="action" value="test"<?= $g['stage'] === 'public' ? ' data-confirm="' . e($g['title']) . ' wieder nur für Tester zeigen?"' : '' ?>><?= $g['stage'] === 'public' ? 'Zurück: nur Tester' : 'Jetzt für Tester freischalten' ?></button></form>
        <?php endif ?>
        <?php if ($g['stage'] !== 'public'): ?>
          <form method="post" action="/admin/games/<?= e($slug) ?>"><?= Csrf::field() ?><button class="btn" name="action" value="public" data-confirm="<?= e($g['title']) ?> jetzt für alle freischalten?">Jetzt für alle freischalten</button></form>
        <?php endif ?>
        <?php if ($g['stage'] !== 'admin' || $g['test_at'] !== null || $g['public_at'] !== null): ?>
          <form method="post" action="/admin/games/<?= e($slug) ?>"><?= Csrf::field() ?><button class="btn plain" name="action" value="admin" data-confirm="<?= e($g['title']) ?> nur noch für Admins zeigen und den Zeitplan löschen?">Nur für Admins</button></form>
        <?php endif ?>
      </div>
    </section>
  <?php endforeach ?>
  <?php if (!$games): ?><p>Noch keine Spiele. Ein Spiel kommt mit <code>games/&lt;kürzel&gt;/game.php</code> und <code>php bin/import-game.php</code> dazu.</p><?php endif ?>
  <p class="hint">Ergebnisse aus der Zeit vor der Freigabe für alle kommen danach in keine öffentliche Bestenliste.</p>
</div>
