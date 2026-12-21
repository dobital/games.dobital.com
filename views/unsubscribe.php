<section class="sheet">
  <h1><?= e(t('Newsletter abbestellen')) ?></h1>
  <p><?= e(t('Du bekommst dann keine Ausgabe mehr. Dein Konto und deine Highscores bleiben.')) ?></p>
  <form method="post" action="/newsletter/unsubscribe?u=<?= e($u) ?>&amp;t=<?= e($t) ?>">
    <p><button class="btn"><?= e(t('Newsletter abbestellen')) ?></button></p>
  </form>
</section>
