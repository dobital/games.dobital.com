# games.dobital.com

Portal für selbst entwickelte Browser-Spiele: Startseite mit Bestenlisten, Konten mit bestätigter E-Mail-Adresse, Speicherpunkte, exklusive Level, Newsletter und Verwaltung.

PHP ab 8.1 und MySQL/MariaDB, ohne Framework, ohne Composer, ohne Build-Schritt. Gebraucht werden die PHP-Module `pdo_mysql`, `sodium` und `openssl`.

## Aufbau

- `public/` – der einzige öffentliche Ordner: `index.php` nimmt alle Anfragen an, `play/<kürzel>/` enthält die Spiele (ausgeliefert von `src/PlayFiles.php`)
- `src/` – Programmcode, `src/Controllers/` die Seiten, `src/GameApi.php` die Schnittstelle der Spiele
- `views/` – HTML-Vorlagen; `name.en.php` oder `name.fr.php` ersetzt eine ganze Vorlage für diese Sprache (bisher nur die Datenschutzerklärung)
- `lang/` – Übersetzungen ins Englische und Französische
- `games/<kürzel>/game.php` – Angaben zu jedem Spiel
- `db/` – Tabellen; neue Dateien `002_….sql` laufen beim nächsten Aufruf von selbst
- `bin/` – `import-game.php` (Spiel übernehmen), `cron.php`, `router.php` (Entwicklung)
- `tests/` – Durchlauf aller Funktionen über HTTP

## Spiele übernehmen

Die Spiele bleiben eigene Repositories. Ins Portal kommt ihr fertiger Build:

```bash
(cd ../chroma-chute && npm run build) && php bin/import-game.php chroma-chute ../chroma-chute/dist
```

```bash
(cd ../Starbugs && npm run build) && php bin/import-game.php starbugs ../Starbugs/dist
```

Die Dateien landen in `public/play/<kürzel>/`, Prüfregeln und Spieldaten in `games/<kürzel>/`. Beides steht nicht im Git, muss also vor dem Hochladen erzeugt werden.

**Neues Spiel:** `games/<kürzel>/game.php` nach einem vorhandenen Vorbild anlegen, Titelbild als `public/assets/games/<kürzel>.webp` (1140 × 642) ablegen, importieren. Zunächst sehen es nur Admins; für Tester und für alle wird es unter Verwaltung → Spiele freigeschaltet (siehe unten). Mit `'release' => 'test'` oder `'public'` in `game.php` startet es gleich in dieser Stufe. Das Spiel braucht in `api/lib/validate.php` die vier Funktionen `<prefix>_clean_stats`, `_level_errors`, `_level_score` und `_clean_name` und in `api/gamedata.json` eine Liste `levels`, so wie Starbugs und Chroma Chute.

## Sprachen

Das Portal spricht Deutsch, Englisch und Französisch. Die Verwaltung bleibt deutsch.

- Im Code steht immer der deutsche Text, umschlossen von `t('…')`. Er ist zugleich der Schlüssel in `lang/en.php` und `lang/fr.php`. Fehlt dort ein Eintrag, erscheint der deutsche Text.
- Platzhalter wie `{name}` oder `{link}…{/link}` werden in der Übersetzung genauso geschrieben, ihre Stellung im Satz ist frei.
- Wer einen Text im Code ändert, ändert damit den Schlüssel und muss beide Wörterbücher anpassen. `php tests/run.php` meldet fehlende, verwaiste und unvollständige Einträge.
- Die Sprache kommt aus dem Cookie `lang` (gesetzt über die Fahne in der Kopfzeile), sonst aus der Browsersprache. Angemeldete Spieler bekommen E-Mails, die sie nicht selbst auslösen, etwa den Newsletter, in ihrer zuletzt gewählten Sprache. Den Inhalt des Newsletters schreibt die Verwaltung weiterhin nur einmal.
- Spieltexte (Untertitel, Beschreibung, Fakten) stehen je Sprache in `games/<kürzel>/game.php`. Mit `lang_key` nennt die Datei den localStorage-Schlüssel, unter dem das Spiel seine Sprache speichert. Beim Sprachwechsel im Portal wird er mitgesetzt, damit das Spiel in derselben Sprache startet.
- Das helle oder dunkle Design merkt sich der Browser (localStorage `theme`). Ohne Wahl gilt die Einstellung des Systems.

## Einladungen

Unter Verwaltung → Einladungen gehen Einladungen per E-Mail raus, in der gewählten Sprache und auf Wunsch mit einer persönlichen Zeile. Der Link gilt 14 Tage. Wer ihn öffnet, legt Spielname und Passwort fest und ist sofort freigeschaltet: Der Link kam an die Adresse, eine zweite Bestätigung wäre doppelt. Ungenutzte Einladungen verschwinden nach 30 Tagen, angenommene lassen nur den Vermerk am Konto zurück.

Auf derselben Seite lässt sich die Registrierung auf „nur mit Einladung“ umstellen, etwa für einen geschlossenen Test. Dann verschwinden die Knöpfe „Konto anlegen“, `/register` erklärt ohne Einladung, dass es gerade nur mit Einladung geht, und Spielen ohne Konto und Anmelden bleiben, wie sie sind.

## Rollen und Freigabe der Spiele

Jedes Konto hat eine Rolle, vergeben unter Verwaltung → Spieler. Jede Änderung steht im Protokoll der Übersicht.

| Rolle | darf |
|---|---|
| `player` | spielen, Standard für jedes neue Konto |
| `test-player` | zusätzlich Spiele, die für Tester freigeschaltet sind |
| `admin` | alles, auch jedes noch nicht freigeschaltete Spiel; die Verwaltung aber nur mit Zwei-Faktor-Anmeldung |

- Seine eigene Admin-Rolle kann niemand abgeben, nur ein anderer Admin kann sie wegnehmen. So bleibt immer ein Admin übrig.
- **`admin_emails`** in `config.php` bleibt der Rückweg: Wer mit einer dieser Adressen angemeldet ist, ist immer Admin, egal welche Rolle am Konto steht. So kommt der erste Admin ohne Eingriff in die Datenbank hinein, und wer den Server betreibt, kann sich nicht aussperren. Mehr Rechte als bisher gibt das nicht: Wer `config.php` ändern kann, kann ohnehin alles. In der Spielerliste stehen diese Konten mit dem Vermerk `(admin_emails)`, ihre Rolle lässt sich dort nicht wegnehmen. Weitere Admins brauchen keinen Eintrag in der Liste.
- **Freigabe in Stufen** unter Verwaltung → Spiele: 1. nur Admins, 2. auch Tester, 3. alle, auch Gäste. Für Stufe 2 und 3 lässt sich je ein Zeitpunkt (deutsche Zeit) eintragen; ab dann gilt die Stufe von selbst, ohne Cron. Daneben gibt es „Jetzt für Tester freischalten“, „Jetzt für alle freischalten“ und „Nur für Admins“ (löscht den Zeitplan). Jede Änderung steht im Protokoll. Gespeichert wird das in der Tabelle `game_release`; findet das Portal ein Spiel zum ersten Mal, legt es die Zeile mit der Stufe aus `'release'` in `game.php` an (ohne Angabe: nur Admins).
- Wer ein Spiel noch nicht sehen darf, bekommt für Startseite, `/games/<kürzel>`, die Dateien unter `/play/<kürzel>/` und die Schnittstelle dieselbe 404 wie für ein Spiel, das es nicht gibt. Tester sehen es mit dem Vermerk „Noch nicht öffentlich“, Admins in Stufe 1 mit „Nur für Admins sichtbar“, die Spielseite zeigt jeweils einen Hinweis.
- Ergebnisse aus der Zeit vor der Freigabe für alle werden als Test markiert (`scores.test`). Tester sehen sie in den Listen des Spiels. Sobald es für alle freigeschaltet ist, erscheinen sie in keiner Bestenliste mehr, auch nicht in der Verwaltung.
- Damit die Sperre greift, liefert `index.php` alle Dateien unter `/play/` aus, nicht der Webserver direkt. Sie gehen mit `ETag` und `Cache-Control: no-cache` raus, ein neuer Import ist also sofort da; noch nicht für alle freigeschaltete zusätzlich mit `private`, damit kein fremder Zwischenspeicher sie aufhebt. PHP-Dateien und versteckte Dateien in diesen Ordnern liefert es nie aus.

## Veröffentlichen

1. Beim Webhoster eine Datenbank anlegen und die Subdomain `games.dobital.com` mit HTTPS **auf den Ordner `public/`** zeigen lassen.
2. Spiele importieren (siehe oben), dann alles außer `.git`, `tests` und `var/*` hochladen.
3. `config/config.sample.php` als `config/config.php` kopieren und ausfüllen. Die Tabellen legt das Portal beim ersten Aufruf selbst an.
4. Cronjob alle fünf Minuten einrichten: `php /pfad/bin/cron.php`. Kann der Webhoster nur Adressen aufrufen, in `config.php` einen `cron_key` setzen und `https://games.dobital.com/cron/<cron_key>` eintragen. Ohne Cronjob geht kein Newsletter raus.
5. Damit E-Mails nicht im Spam landen: Für die Absender-Domain müssen SPF, DKIM und DMARC eingerichtet sein. Das geht in der DNS-Verwaltung des Webhosters.
6. Mit einer Adresse aus `admin_emails` ein Konto anlegen und im Konto die Zwei-Faktor-Anmeldung einschalten. Danach erscheint oben „Verwaltung“. Weitere Admins und Tester bekommen ihre Rolle dort unter „Spieler“.
7. Prüfen, dass `https://games.dobital.com/.htaccess` gesperrt ist und `https://games.dobital.com/play/starbugs/api/scores.php` mit `{"ok":true,…}` antwortet. Gibt es ein unveröffentlichtes Spiel, muss `https://games.dobital.com/play/<kürzel>/` ohne Anmeldung mit 404 antworten.

Die Serverregeln stehen in `public/.htaccess` (Apache). Auf nginx müssen sie nachgebaut werden. Wichtig dabei: Alles unter `/play/` muss an `index.php` gehen. Liefert der Webserver diese Dateien selbst aus, sind unveröffentlichte Spiele für jeden abrufbar.

## Schnittstelle für Spiele

Ein Spiel unter `/play/<kürzel>/` ruft relative Adressen auf. `start.php`, `level.php`, `submit.php` und `scores.php` verhalten sich wie die PHP-API, die Starbugs und Chroma Chute selbst mitbringen. Bei angemeldeten Spielern setzt das Portal immer den Spielnamen des Kontos ein, egal was das Spiel schickt.

| Aufruf | Zweck |
|---|---|
| `GET api/me.php` | `member`, `name`, `lang`, `unlocked`, `saves`, `exclusive`: Ist jemand angemeldet (dann keine Namens- und Sprachwahl zeigen, `lang` gilt), bis zu welchem Level darf ein neues Spiel beginnen, gibt es Speicherpunkte? |
| `POST api/save.php` `{run, slot, state}` | Speicherpunkt nach einem geschafften Level anlegen, `slot` 1 bis 3 |
| `POST api/start.php` `{level: n}` | Neues Spiel auf einem geschafften Level beginnen, `n` bis `unlocked`; nur mit Konto |
| `POST api/start.php` `{save: slot}` | Ab einem Speicherpunkt weiterspielen; die Antwort enthält `level`, `score` und `state` |
| `GET api/exclusive.php?id=…` | Leveldaten aus `games/<kürzel>/exclusive/<id>.json`, nur mit Konto |

`state` enthält, was der Server nicht selbst weiß (Leben, Ausrüstung). Erlaubte Felder und Wertebereiche stehen als `save_state` in `game.php`, alles andere wird verworfen. Level und Punkte kommen aus dem geprüften Spielverlauf auf dem Server.

Geschaffte Level merkt sich das Portal je Konto und Spiel, sobald `level.php` sie bestätigt (Tabelle `progress`). Frei sind alle geschafften Level, Level 1 immer.

Kann ein Spiel speichern und laden, in seiner `game.php` `'saves' => true` setzen, bietet es angemeldeten Spielern die Levelwahl an, `'level_choice' => true`. Erst dann erwähnt das Portal Speicherpunkte oder Levelwahl.

## Regeln der Bestenlisten

- **Alle Zeiten:** nur Spieler mit Konto, jeder mit seinem besten Ergebnis.
- **Letzte 24 Stunden:** auch Gäste. Deren Einträge werden danach gelöscht. Nutzt ein Gast den Namen eines Spielers, steht dort „GAST“.
- **Ab späterem Level:** eigene Liste für Spiele, die auf einem gewählten Level oder an einem Speicherpunkt beginnen. Sonst hätte einen Vorteil, wer ein schweres Level beliebig oft neu lädt oder mit allen Leben spät einsteigt.

## Sicherheit

- Registrierung mit Double-Opt-in. Zum Freischalten gehört auch das Passwort, damit niemand mit einer fremden Adresse ein Konto vorbereiten kann. Unbestätigte Konten verschwinden nach 48 Stunden.
- Passwörter mit mindestens 12 Zeichen, gespeichert mit Argon2id. Zwei-Faktor-Anmeldung (TOTP) mit Wiederherstellungscodes, für die Verwaltung Pflicht.
- Sitzungen, Einmal-Links und Wiederherstellungscodes stehen nur als Hash in der Datenbank, 2FA-Schlüssel und wartende E-Mails verschlüsselt.
- Keine Meldung verrät, ob es zu einer E-Mail-Adresse ein Konto gibt.
- Versuche sind je Konto und je Netz begrenzt. IP-Adressen werden nur als Prüfsumme gespeichert.
- Formulare mit CSRF-Schutz, strenge Content-Security-Policy ohne Inline-Skripte, keine Inhalte von fremden Servern.
- Spiele laufen auf derselben Domain wie das Portal. Deshalb nur eigene Spiele aufnehmen: Ein fremdes Spiel könnte im Namen des angemeldeten Spielers handeln.

## Entwicklung und Tests

`config/config.php` anlegen mit `'base_url' => 'http://localhost:8090'` und `'transport' => 'log'` (E-Mails landen dann als Dateien in `var/mail/`), dann:

```bash
php -S localhost:8090 -t public bin/router.php
```

Die Tests brauchen PHP ab 8.4 und eine eigene Datenbank, deren Name auf `_test` endet. **Sie wird bei jedem Lauf geleert.** Zugang über `PORTAL_TEST_DSN`, `PORTAL_TEST_USER` und `PORTAL_TEST_PASS`, voreingestellt sind Datenbank `games_test` und Benutzer `games` mit Passwort `games` auf `127.0.0.1`.

```bash
php tests/run.php
```
