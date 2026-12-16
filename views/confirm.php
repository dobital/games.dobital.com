<?php use Portal\{Csrf, Newsletter}; ?>
<section class="sheet">
  <h1>Willkommen, <span class="arcade"><?= e($user['name']) ?></span></h1>
  <p>Gib dein Passwort ein, dann ist dein Konto frei und du bist angemeldet.</p>
  <form method="post" action="/bestaetigen">
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <input type="email" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden>
    <div class="field">
      <label for="password">Passwort</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required autofocus data-reveal <?= $error ? 'aria-invalid="true" aria-describedby="fehler"' : '' ?>>
      <?php if ($error): ?><p id="fehler" class="error"><?= e($error) ?></p><?php endif ?>
    </div>
    <label class="check"><input type="checkbox" name="newsletter" value="1" <?= $user['newsletter'] ? 'checked' : '' ?>> <span><?= e(Newsletter::WORDING) ?> <em>Freiwillig.</em></span></label>
    <p><button class="btn">Konto freischalten</button></p>
  </form>
</section>
