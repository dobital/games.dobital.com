<?php use Portal\{Csrf, Games, View}; ?>
<div class="wrap admin">
  <h1>Highscores</h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <p><?php foreach ($games as $slug => $g): ?><a class="chip" href="/admin/highscores?game=<?= e($slug) ?>"<?= $slug === $game['slug'] ? ' aria-current="true"' : '' ?>><?= e($g['title']) ?><?= $g['published'] ? '' : ' (unveröffentlicht)' ?></a> <?php endforeach ?></p>
  <?php foreach ($lists as $label => $entries): ?>
    <h2><?= e($label) ?></h2>
    <?php if (!$entries): ?><p>Keine Einträge.</p><?php else: ?>
    <div class="table"><table><thead><tr><th class="num">Platz</th><th>Name</th><th class="num">Punkte</th><th>Erreicht</th><th>Datum</th><th></th></tr></thead><tbody>
      <?php foreach ($entries as $i => $s): ?><tr><td class="num"><?= $i + 1 ?></td><td class="arcade"><?= e($s['name']) ?><?= $s['guest'] ? ' <small>Gast</small>' : '' ?></td><td class="num"><?= View::number($s['score']) ?></td><td><?= e(Games::reached($game, $s)) ?></td><td><?= View::date(strtr($s['date'], ['T' => ' ', 'Z' => '']), 'd.m.Y H:i') ?></td>
        <td><form method="post" action="/admin/highscores/<?= e($s['id']) ?>" data-confirm="Diesen Eintrag löschen?"><?= Csrf::field() ?><button class="link danger">Löschen</button></form></td></tr><?php endforeach ?>
    </tbody></table></div><?php endif ?>
  <?php endforeach ?>
</div>
