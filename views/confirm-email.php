<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1><?= e(t('Neue E-Mail-Adresse')) ?></h1>
  <p><?= t('Dein Konto soll ab jetzt {email} verwenden.', ['email' => '<strong>' . e($email) . '</strong>']) ?></p>
  <form method="post" action="/email-bestaetigen">
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <p><button class="btn"><?= e(t('Adresse bestätigen')) ?></button></p>
  </form>
</section>
