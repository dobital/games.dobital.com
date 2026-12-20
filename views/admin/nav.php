<nav class="tabs" aria-label="Verwaltung">
  <?php foreach (['/admin' => 'Übersicht', '/admin/spieler' => 'Spieler', '/admin/highscores' => 'Highscores', '/admin/einladungen' => 'Einladungen', '/admin/newsletter' => 'Newsletter'] as $href => $label): ?>
    <a href="<?= $href ?>"<?= Portal\Http::path() === $href ? ' aria-current="page"' : '' ?>><?= $label ?></a>
  <?php endforeach ?>
</nav>
<?php if (!empty($notice)): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif ?>
