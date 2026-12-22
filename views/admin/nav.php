<nav class="tabs" aria-label="Verwaltung">
  <?php foreach (['/admin' => 'Übersicht', '/admin/players' => 'Spieler', '/admin/games' => 'Spiele', '/admin/highscores' => 'Highscores', '/admin/invites' => 'Einladungen', '/admin/newsletter' => 'Newsletter'] as $href => $label): ?>
    <a href="<?= $href ?>"<?= Portal\Http::path() === $href ? ' aria-current="page"' : '' ?>><?= $label ?></a>
  <?php endforeach ?>
</nav>
<?php if (!empty($notice)): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif ?>
