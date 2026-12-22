<?php use Portal\{Config, Invites, Users}; ?>
<article class="sheet text">
  <h1>Datenschutz</h1>
  <p>Diese Seite gilt für games.dobital.com. Verantwortlich ist Armin Dobratz, Dobital. Anschrift und Kontakt stehen im <a href="<?= e(Config::get('imprint_url')) ?>">Impressum</a>.</p>

  <h2>Spielen ohne Konto</h2>
  <p>Trägst du ein Ergebnis in die Bestenliste ein, speichern wir den eingegebenen Namen, Punkte, Level und Zeitpunkt. Einträge von Gästen löschen wir nach 24 Stunden. Um Schummeln zu erkennen, speichern wir den Spielverlauf (gemeldete Punkte je Level) höchstens sieben Tage. Rechtsgrundlage ist unser berechtigtes Interesse an einer fairen Bestenliste (Art. 6 Abs. 1 lit. f DSGVO).</p>
  <p>Die Spiele merken sich Ergebnisse, Sprache und Ton zusätzlich im Speicher deines Browsers. Diese Daten werden nicht an uns übertragen.</p>

  <h2>Konto</h2>
  <p>Für ein Konto speichern wir Spielname, E-Mail-Adresse, Passwort (nur als Hash, nicht lesbar), Zeitpunkt von Registrierung, Bestätigung und letzter Anmeldung, die Sprache für E-Mails sowie deine Highscores, geschafften Level und Speicherpunkte. Spielname und Highscores sind öffentlich. Rechtsgrundlage ist der Nutzungsvertrag (Art. 6 Abs. 1 lit. b DSGVO). Wer unter 16 ist, braucht für ein Konto das Einverständnis der Eltern.</p>
  <p>Bestätigst du deine E-Mail-Adresse nicht innerhalb von <?= Users::CONFIRM_HOURS ?> Stunden, löschen wir die Angaben. Dein Konto kannst du jederzeit selbst löschen. Dann entfernen wir alle zugehörigen Daten sofort. Vom Spielnamen bleibt 90 Tage lang eine verschlüsselte Prüfsumme, damit ihn niemand übernimmt.</p>

  <h2>Einladungen</h2>
  <p>Lädt dich die Verwaltung per E-Mail ein, speichern wir deine Adresse, die Sprache der Einladung und eine eventuelle persönliche Zeile, um dir die Einladung zu schicken (Art. 6 Abs. 1 lit. f DSGVO). Nimmst du sie nicht an, löschen wir diese Angaben nach <?= Invites::KEEP_DAYS ?> Tagen. Nimmst du sie an, bleibt nur vermerkt, dass dein Konto auf eine Einladung zurückgeht.</p>

  <h2>Newsletter</h2>
  <p>Den Newsletter bekommst du nur, wenn du ihn bestellst und deine E-Mail-Adresse bestätigt ist (Art. 6 Abs. 1 lit. a DSGVO). Bestellen kannst du ihn ab 16 Jahren. Als Nachweis speichern wir Zeitpunkt, Wortlaut der Einwilligung und eine Prüfsumme deiner IP-Adresse. Abbestellen kannst du ihn jederzeit über den Link in jeder Ausgabe oder in deinem Konto. Wir messen nicht, ob du Ausgaben öffnest oder Links anklickst.</p>

  <h2>Cookies</h2>
  <p>Wir setzen nur technisch notwendige Cookies: <code>sid</code> hält dich angemeldet, <code>csrf</code> schützt Formulare vor Missbrauch, <code>mfa</code> gilt kurz während der Zwei-Faktor-Anmeldung, <code>lang</code> merkt sich die gewählte Sprache. Ob du das helle oder dunkle Design willst, merkt sich dein Browser, ohne es an uns zu übertragen. Es gibt keine Werbung, keine Analyse-Dienste und keine Inhalte von fremden Servern.</p>

  <h2>Sicherheit und Server-Protokolle</h2>
  <p>Um Angriffe abzuwehren, zählen wir Anmeldeversuche höchstens 24 Stunden lang, IP-Adressen dabei nur als Prüfsumme. Unser Webhoster protokolliert Zugriffe auf die Seite (IP-Adresse, Zeitpunkt, aufgerufene Adresse, Browser) für einen sicheren Betrieb (Art. 6 Abs. 1 lit. f DSGVO).</p>

  <h2>Deine Rechte</h2>
  <p>Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung, Datenübertragbarkeit und Widerspruch. Eine Einwilligung kannst du jederzeit für die Zukunft widerrufen. Deine Daten kannst du im Konto selbst herunterladen und löschen. Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren.</p>
</article>
