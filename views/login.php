<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1><?= e(t('Anmelden')) ?></h1>
  <form method="post" action="/anmelden">
    <?= Csrf::field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
    <div class="field">
      <label for="email"><?= e(t('E-Mail-Adresse')) ?></label>
      <input id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="username" required>
    </div>
    <div class="field">
      <label for="password"><?= e(t('Passwort')) ?></label>
      <input id="password" name="password" type="password" autocomplete="current-password" required data-reveal>
    </div>
    <label class="check"><input type="checkbox" name="remember" value="1"> <span><?= e(t('Auf diesem Gerät angemeldet bleiben')) ?></span></label>
    <p><button class="btn"><?= e(t('Anmelden')) ?></button></p>
  </form>
  <p class="alt"><a href="/passwort-vergessen"><?= e(t('Passwort vergessen?')) ?></a><?php if (Portal\Invites::open()): ?><br><?= e(t('Noch kein Konto?')) ?> <a href="/registrieren"><?= e(t('Konto anlegen')) ?></a><?php endif ?></p>
</section>
