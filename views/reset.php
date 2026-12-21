<?php use Portal\{Csrf, Password}; ?>
<section class="sheet">
  <h1><?= e(t('Neues Passwort')) ?></h1>
  <form method="post" action="/reset-password">
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <input type="email" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden>
    <div class="field">
      <label for="password"><?= e(t('Neues Passwort für {name}', ['name' => $user['name']])) ?></label>
      <input id="password" name="password" type="password" minlength="<?= Password::MIN ?>" maxlength="72" autocomplete="new-password" required data-reveal <?= $error ? 'aria-invalid="true" aria-describedby="form-error"' : '' ?>>
      <?php if ($error): ?><p id="form-error" class="error"><?= e($error) ?></p><?php endif ?>
      <p class="hint"><?= e(t('Mindestens {n} Zeichen.', ['n' => Password::MIN])) ?></p>
    </div>
    <div class="field">
      <label for="password2"><?= e(t('Neues Passwort wiederholen')) ?></label>
      <input id="password2" name="password_repeat" type="password" maxlength="72" autocomplete="new-password" required data-reveal data-match="password" data-mismatch="<?= e(t('Die beiden neuen Passwörter stimmen nicht überein.')) ?>">
    </div>
    <p><button class="btn"><?= e(t('Passwort speichern')) ?></button></p>
  </form>
</section>
