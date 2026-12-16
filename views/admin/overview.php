<?php use Portal\View; ?>
<div class="wrap admin">
  <h1>Verwaltung</h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <dl class="stats"><?php foreach ($stats as $label => $n): ?><div><dt><?= e($label) ?></dt><dd><?= View::number($n) ?></dd></div><?php endforeach ?></dl>
  <h2>E-Mail-Versand</h2>
  <p><?= $queue ? e($queue) . ' E-Mails warten.' : 'Die Warteschlange ist leer.' ?>
    <?php if ($cron === null): ?><strong class="error">Der Cronjob ist noch nie gelaufen. Ohne ihn geht kein Newsletter raus.</strong>
    <?php else: ?>Letzter Cron-Lauf: <?= View::date($cron, 'd.m.Y H:i') ?>.<?php if (strtotime($cron) < time() - 3600): ?> <strong class="error">Das ist über eine Stunde her. Bitte den Cronjob prüfen.</strong><?php endif ?><?php endif ?></p>
  <?php if ($queueError): ?><p class="error">Letzter Fehler: <?= e($queueError) ?></p><?php endif ?>
  <h2>Protokoll</h2>
  <?php if (!$log): ?><p>Noch keine Eingriffe.</p><?php else: ?>
  <div class="table"><table><thead><tr><th>Zeit</th><th>Wer</th><th>Was</th><th>Ziel</th></tr></thead><tbody>
    <?php foreach ($log as $l): ?><tr><td><?= View::date($l['created_at'], 'd.m.Y H:i') ?></td><td><?= e($l['name'] ?? '–') ?></td><td><?= e($l['action']) ?></td><td><?= e($l['target']) ?></td></tr><?php endforeach ?>
  </tbody></table></div><?php endif ?>
</div>
