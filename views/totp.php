<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1>Zwei-Faktor-Anmeldung</h1>
  <p>Lege in deiner Authenticator-App (zum Beispiel Aegis, 2FAS oder Google Authenticator) ein neues Konto an und gib diesen Schlüssel ein:</p>
  <p class="secret"><?= e(implode(' ', str_split($secret, 4))) ?></p>
  <p>Auf dem Handy geht es direkt: <a href="<?= e($uri) ?>">In der App öffnen</a></p>
  <form method="post" action="/konto/zwei-faktor/ein">
    <?= Csrf::field() ?>
    <div class="field">
      <label for="code">Code aus der App</label>
      <input id="code" name="code" class="arcade" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus <?= $error ? 'aria-invalid="true" aria-describedby="fehler"' : '' ?>>
      <?php if ($error): ?><p id="fehler" class="error"><?= e($error) ?></p><?php endif ?>
    </div>
    <p><button class="btn">Einschalten</button> <a href="/konto">Abbrechen</a></p>
  </form>
</section>
