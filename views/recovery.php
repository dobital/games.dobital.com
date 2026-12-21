<section class="sheet">
  <h1><?= e(t('Wiederherstellungscodes')) ?></h1>
  <p><?= e(t('Die Zwei-Faktor-Anmeldung ist eingeschaltet. Bewahre diese Codes sicher auf, am besten im Passwortmanager. Jeder gilt einmal, falls du dein Handy verlierst. Wir zeigen sie nur jetzt.')) ?></p>
  <ul class="codes"><?php foreach ($codes as $c): ?><li><?= e($c) ?></li><?php endforeach ?></ul>
  <p><a class="btn" href="/account"><?= e(t('Ich habe sie gespeichert')) ?></a></p>
</section>
