<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1><?= e(t('Passwort vergessen')) ?></h1>
  <p><?= e(t('Wir schicken dir einen Link, mit dem du ein neues Passwort setzt.')) ?></p>
  <form method="post" action="/passwort-vergessen">
    <?= Csrf::field() ?>
    <div class="field">
      <label for="email"><?= e(t('E-Mail-Adresse')) ?></label>
      <input id="email" name="email" type="email" autocomplete="username" required>
    </div>
    <p><button class="btn"><?= e(t('Link schicken')) ?></button></p>
  </form>
</section>
