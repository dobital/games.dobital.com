<section class="sheet">
  <h1><?= e($title) ?></h1>
  <p><?= e($text) ?></p>
  <?php if ($link): ?><p><a class="btn" href="<?= e($link[1]) ?>"><?= e($link[0]) ?></a></p><?php endif ?>
</section>
