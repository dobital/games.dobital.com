<?php
// Bestenliste als Anzeigetafel: $entries, $game, $empty, optional $me (eigener Name)
use Portal\{Games, View};
?>
<?php if (!$entries): ?>
  <p class="board-empty"><?= e($empty) ?></p>
<?php else: ?>
  <ol class="board">
    <?php foreach ($entries as $i => $s): ?>
      <li<?= !$s['guest'] && $s['name'] === ($me ?? null) ? ' class="me"' : '' ?>>
        <span class="pos"><?= $i + 1 ?></span>
        <span class="who"><?= e($s['name']) ?><?php if ($s['guest']): ?> <small><?= e(t('Gast')) ?></small><?php endif ?></span>
        <span class="far"><?= e(Games::reached($game, $s)) ?></span>
        <span class="pts"><?= View::number($s['score']) ?></span>
      </li>
    <?php endforeach ?>
  </ol>
<?php endif ?>
