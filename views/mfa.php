<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1><?= e(t('Code eingeben')) ?></h1>
  <p><?= e(t('Öffne deine Authenticator-App und gib den sechsstelligen Code ein. Ein Wiederherstellungscode geht auch.')) ?></p>
  <form method="post" action="/anmelden/code">
    <?= Csrf::field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field">
      <label for="code"><?= e(t('Code')) ?></label>
      <input id="code" name="code" class="arcade" inputmode="numeric" autocomplete="one-time-code" maxlength="24" required autofocus <?= $error ? 'aria-invalid="true" aria-describedby="fehler"' : '' ?>>
      <?php if ($error): ?><p id="fehler" class="error"><?= e($error) ?></p><?php endif ?>
    </div>
    <p><button class="btn"><?= e(t('Anmelden')) ?></button></p>
  </form>
</section>
