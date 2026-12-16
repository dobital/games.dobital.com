<?php use Portal\{Csrf, Password}; ?>
<section class="sheet">
  <h1>Neues Passwort</h1>
  <form method="post" action="/passwort-neu">
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <input type="email" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden>
    <div class="field">
      <label for="password">Neues Passwort für <?= e($user['name']) ?></label>
      <input id="password" name="password" type="password" maxlength="72" autocomplete="new-password" required data-reveal <?= $error ? 'aria-invalid="true" aria-describedby="fehler"' : '' ?>>
      <?php if ($error): ?><p id="fehler" class="error"><?= e($error) ?></p><?php endif ?>
      <p class="hint">Mindestens <?= Password::MIN ?> Zeichen.</p>
    </div>
    <p><button class="btn">Passwort speichern</button></p>
  </form>
</section>
