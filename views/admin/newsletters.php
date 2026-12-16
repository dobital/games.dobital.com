<?php use Portal\View; $words = ['draft' => 'Entwurf', 'sending' => 'wird verschickt', 'sent' => 'verschickt']; ?>
<div class="wrap admin">
  <h1>Newsletter</h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <p><?= View::number($recipients) ?> Spieler haben den Newsletter bestellt.</p>
  <p><a class="btn" href="/admin/newsletter/neu">Neue Ausgabe</a></p>
  <?php if ($issues): ?>
  <div class="table"><table><thead><tr><th>Betreff</th><th>Status</th><th class="num">Verschickt</th><th class="num">Fehlgeschlagen</th><th>Datum</th></tr></thead><tbody>
    <?php foreach ($issues as $i): ?><tr><td><a href="/admin/newsletter/<?= e($i['id']) ?>"><?= e($i['subject']) ?></a></td><td><?= $words[$i['status']] ?></td><td class="num"><?= $i['status'] === 'draft' ? '–' : e($i['sent']) . ' von ' . e($i['recipients']) ?></td><td class="num"><?= e($i['failed']) ?></td><td><?= View::date($i['started_at'] ?? $i['created_at'], 'd.m.Y H:i') ?></td></tr><?php endforeach ?>
  </tbody></table></div>
  <?php endif ?>
</div>
