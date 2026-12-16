<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1>Neue E-Mail-Adresse</h1>
  <p>Dein Konto soll ab jetzt <strong><?= e($email) ?></strong> verwenden.</p>
  <form method="post" action="/email-bestaetigen">
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <p><button class="btn">Adresse bestätigen</button></p>
  </form>
</section>
