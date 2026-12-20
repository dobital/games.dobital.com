<section class="sheet">
  <h1><?= e(t('Schau in dein Postfach')) ?></h1>
  <p><?= t('Wir haben eine E-Mail an {email} geschickt. Öffne den Link darin und gib dein Passwort ein, dann ist dein Konto frei.', ['email' => '<strong>' . e($email) . '</strong>']) ?></p>
  <p><?= e(t('Nichts angekommen? Sieh im Spam-Ordner nach. Wenn du dich mit deinen Daten anmeldest, schicken wir den Link noch einmal.')) ?></p>
  <p><a href="/anmelden"><?= e(t('Zur Anmeldung')) ?></a></p>
</section>
