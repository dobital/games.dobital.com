<?php use Portal\Csrf; ?>
<section class="sheet">
  <h1>Code eingeben</h1>
  <p>Öffne deine Authenticator-App und gib den sechsstelligen Code ein. Ein Wiederherstellungscode geht auch.</p>
  <form method="post" action="/anmelden/code">
    <?= Csrf::field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field">
      <label for="code">Code</label>
      <input id="code" name="code" class="arcade" inputmode="numeric" autocomplete="one-time-code" maxlength="24" required autofocus <?= $error ? 'aria-invalid="true" aria-describedby="fehler"' : '' ?>>
      <?php if ($error): ?><p id="fehler" class="error"><?= e($error) ?></p><?php endif ?>
    </div>
    <p><button class="btn">Anmelden</button></p>
  </form>
</section>
