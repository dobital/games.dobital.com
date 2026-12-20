<?php use Portal\{Csrf, Newsletter, Password, PlayerName, View}; ?>
<section class="sheet">
  <h1><?= e(t('Konto anlegen')) ?></h1>
  <?php if (!empty($invite)): ?><p class="notice"><?= e(t('Du bist eingeladen! Such dir einen Spielnamen und ein Passwort aus, dann kann es losgehen.')) ?></p><?php endif ?>
  <p class="hint intro"><?= e(t('Du bist unter 16? Dann leg das Konto nur an, wenn deine Eltern einverstanden sind.')) ?></p>
  <form method="post" action="/registrieren" novalidate>
    <?= Csrf::field() ?>
    <?php if (!empty($invite)): ?><input type="hidden" name="einladung" value="<?= e($token) ?>"><?php endif ?>
    <div class="field">
      <label for="name"><?= e(t('Spielname')) ?></label>
      <input id="name" name="name" class="arcade" value="<?= e($old['name'] ?? '') ?>" minlength="<?= PlayerName::MIN ?>" maxlength="<?= PlayerName::MAX ?>" autocomplete="nickname" autocapitalize="characters" spellcheck="false" required aria-describedby="name-hint name-state" data-name-check <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
      <div class="scoreboard preview" aria-hidden="true"><ol class="board"><li class="me"><span class="pos">1</span><span class="who" data-name-preview="<?= e(t('DEIN NAME')) ?>"><?= e(t('DEIN NAME')) ?></span><span class="pts"><?= View::number(186335) ?></span></li></ol></div>
      <p id="name-state" class="<?= isset($errors['name']) ? 'error' : 'hint' ?>" role="status" data-name-state><?= e($errors['name'] ?? '') ?></p>
      <p id="name-hint" class="hint"><?= e(t('So stehst du in allen Bestenlisten. Der Name lässt sich später nicht mehr ändern.')) ?> <?= e(t(PlayerName::RULES)) ?>.</p>
    </div>
    <div class="field">
      <label for="email"><?= e(t('E-Mail-Adresse')) ?></label>
      <?php if (!empty($invite)): ?>
      <input id="email" type="email" value="<?= e($invite['email']) ?>" autocomplete="email" readonly aria-describedby="email-hint">
      <p id="email-hint" class="hint"><?= e(t('An diese Adresse kam deine Einladung. Ändern kannst du sie später im Konto.')) ?> <?= e(t('Andere Spieler sehen sie nicht.')) ?></p>
      <?php else: ?>
      <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" maxlength="190" autocomplete="email" required <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
      <?php if (isset($errors['email'])): ?><p id="email-error" class="error"><?= e($errors['email']) ?></p><?php endif ?>
      <p class="hint"><?= e(t('Andere Spieler sehen sie nicht.')) ?></p>
      <?php endif ?>
    </div>
    <div class="field">
      <label for="password"><?= e(t('Passwort')) ?></label>
      <input id="password" name="password" type="password" maxlength="72" autocomplete="new-password" required data-reveal aria-describedby="password-hint" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
      <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif ?>
      <p id="password-hint" class="hint"><?= e(t('Mindestens {n} Zeichen.', ['n' => Password::MIN])) ?></p>
    </div>
    <div class="trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <label class="check"><input type="checkbox" name="newsletter" value="1" <?= !empty($old['newsletter']) ? 'checked' : '' ?>> <span><?= e(Newsletter::wording()) ?></span></label>
    <p><button class="btn"><?= e(t('Konto anlegen')) ?></button></p>
    <p class="hint"><?= t('Was wir speichern und warum, steht in der {link}Datenschutzerklärung{/link}.', ['link' => '<a href="/datenschutz">', '/link' => '</a>']) ?></p>
  </form>
  <p class="alt"><?= e(t('Schon ein Konto?')) ?> <a href="/anmelden"><?= e(t('Anmelden')) ?></a></p>
</section>
