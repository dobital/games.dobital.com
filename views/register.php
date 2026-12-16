<?php use Portal\{Csrf, Newsletter, Password, PlayerName}; ?>
<section class="sheet">
  <h1>Konto anlegen</h1>
  <form method="post" action="/registrieren" novalidate>
    <?= Csrf::field() ?>
    <div class="field">
      <label for="name">Spielname</label>
      <input id="name" name="name" class="arcade" value="<?= e($old['name'] ?? '') ?>" minlength="<?= PlayerName::MIN ?>" maxlength="<?= PlayerName::MAX ?>" autocomplete="nickname" autocapitalize="characters" spellcheck="false" required aria-describedby="name-hint name-state" data-name-check <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>>
      <div class="scoreboard preview" aria-hidden="true"><ol class="board"><li class="me"><span class="pos">1</span><span class="who" data-name-preview>DEIN NAME</span><span class="pts">186.335</span></li></ol></div>
      <p id="name-state" class="<?= isset($errors['name']) ? 'error' : 'hint' ?>" role="status" data-name-state><?= e($errors['name'] ?? '') ?></p>
      <p id="name-hint" class="hint">So stehst du in allen Bestenlisten. Der Name lässt sich später nicht mehr ändern. <?= e(PlayerName::RULES) ?>.</p>
    </div>
    <div class="field">
      <label for="email">E-Mail-Adresse</label>
      <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" maxlength="190" autocomplete="email" required <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
      <?php if (isset($errors['email'])): ?><p id="email-error" class="error"><?= e($errors['email']) ?></p><?php endif ?>
      <p class="hint">Andere Spieler sehen sie nicht.</p>
    </div>
    <div class="field">
      <label for="password">Passwort</label>
      <input id="password" name="password" type="password" maxlength="72" autocomplete="new-password" required data-reveal aria-describedby="password-hint" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
      <?php if (isset($errors['password'])): ?><p class="error"><?= e($errors['password']) ?></p><?php endif ?>
      <p id="password-hint" class="hint">Mindestens <?= Password::MIN ?> Zeichen.</p>
    </div>
    <div class="trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <label class="check"><input type="checkbox" name="age" value="1" required <?= !empty($old['age']) ? 'checked' : '' ?>> <span>Ich bin mindestens 16 Jahre alt.</span></label>
    <?php if (isset($errors['age'])): ?><p class="error"><?= e($errors['age']) ?></p><?php endif ?>
    <label class="check"><input type="checkbox" name="newsletter" value="1" <?= !empty($old['newsletter']) ? 'checked' : '' ?>> <span><?= e(Newsletter::WORDING) ?> <em>Freiwillig.</em></span></label>
    <p><button class="btn">Konto anlegen</button></p>
    <p class="hint">Was wir speichern und warum, steht in der <a href="/datenschutz">Datenschutzerklärung</a>.</p>
  </form>
  <p class="alt">Schon ein Konto? <a href="/anmelden">Anmelden</a></p>
</section>
