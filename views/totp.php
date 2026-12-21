<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1><?= e(t('Zwei-Faktor-Anmeldung')) ?></h1>
  <p><?= e(t('Lege in deiner Authenticator-App (zum Beispiel Aegis, 2FAS oder Google Authenticator) ein neues Konto an und gib diesen Schlüssel ein:')) ?></p>
  <p class="secret"><?= e(implode(' ', str_split($secret, 4))) ?></p>
  <p><?= e(t('Auf dem Handy geht es direkt:')) ?> <a href="<?= e($uri) ?>"><?= e(t('In der App öffnen')) ?></a></p>
  <form method="post" action="/account/two-factor/enable">
    <?= Csrf::field() ?>
    <div class="field">
      <label for="code"><?= e(t('Code aus der App')) ?></label>
      <input id="code" name="code" class="arcade" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus <?= $error ? 'aria-invalid="true" aria-describedby="form-error"' : '' ?>>
      <?php if ($error): ?><p id="form-error" class="error"><?= e($error) ?></p><?php endif ?>
    </div>
    <p><button class="btn"><?= e(t('Einschalten')) ?></button> <a href="/account"><?= e(t('Abbrechen')) ?></a></p>
  </form>
</section>
