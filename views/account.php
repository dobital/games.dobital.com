<?php
use Portal\{Csrf, Newsletter, Password, Session, View};
$open = fn (string $s): string => $section === $s ? ' open' : '';
$fail = fn (string $s): string => $section === $s && $error ? '<p class="error" role="alert">' . e($error) . '</p>' : '';
$current = fn (string $id): string => '<div class="field"><label for="cur-' . $id . '">Aktuelles Passwort</label><input id="cur-' . $id . '" name="current" type="password" autocomplete="current-password" required></div>';
?>
<div class="wrap account">
  <header class="account-head">
    <h1 class="arcade"><?= e($u['name']) ?></h1>
    <p><?= e($u['email']) ?>, dabei seit <?= View::date($u['verified_at']) ?></p>
    <?php if ($message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endif ?>
  </header>

  <section>
    <h2>Deine Ergebnisse</h2>
    <?php if (!$best): ?>
      <p>Noch keine. <a href="/">Such dir ein Spiel aus</a>, dein bestes Ergebnis steht dann hier.</p>
    <?php else: ?>
      <div class="table"><table>
        <thead><tr><th>Spiel</th><th class="num">Bestes Ergebnis</th><th class="num">Höchstes Level</th><th class="num">Gespielt</th></tr></thead>
        <tbody><?php foreach ($best as $b): ?>
          <tr><td><a href="/spiele/<?= e($b['game']) ?>"><?= e($games[$b['game']]['title'] ?? $b['game']) ?></a></td><td class="num arcade"><?= View::number((int) $b['score']) ?></td><td class="num"><?= e($b['level']) ?></td><td class="num"><?= e($b['runs']) ?>×</td></tr>
        <?php endforeach ?></tbody>
      </table></div>
    <?php endif ?>
  </section>

  <?php if ($saves): ?>
  <section>
    <h2>Speicherpunkte</h2>
    <div class="table"><table>
      <thead><tr><th>Spiel</th><th>Platz</th><th class="num">Level</th><th class="num">Punkte</th><th>Gespeichert</th><th></th></tr></thead>
      <tbody><?php foreach ($saves as $s): ?>
        <tr><td><?= e($games[$s['game']]['title'] ?? $s['game']) ?></td><td><?= e($s['slot']) ?></td><td class="num"><?= e($s['level']) ?></td><td class="num arcade"><?= View::number((int) $s['score']) ?></td><td><?= View::date($s['created_at'], 'd.m.Y H:i') ?></td>
          <td><form method="post" action="/konto/speicherpunkt" data-confirm="Diesen Speicherpunkt löschen?"><?= Csrf::field() ?><input type="hidden" name="game" value="<?= e($s['game']) ?>"><input type="hidden" name="slot" value="<?= e($s['slot']) ?>"><button class="link danger">Löschen</button></form></td></tr>
      <?php endforeach ?></tbody>
    </table></div>
  </section>
  <?php endif ?>

  <section>
    <h2>Newsletter</h2>
    <form method="post" action="/konto/newsletter">
      <?= Csrf::field() ?>
      <?php if ($u['newsletter']): ?>
        <p>Du bekommst den Newsletter an <?= e($u['email']) ?>.</p>
        <button class="btn plain">Newsletter abbestellen</button>
      <?php else: ?>
        <p><?= e(Newsletter::WORDING) ?></p>
        <input type="hidden" name="newsletter" value="1"><button class="btn plain">Newsletter bestellen</button>
      <?php endif ?>
    </form>
  </section>

  <section>
    <h2>Sicherheit</h2>
    <details<?= $open('zwei-faktor') ?>>
      <summary>Zwei-Faktor-Anmeldung <span class="state <?= $u['totp_secret'] ? 'on' : '' ?>"><?= $u['totp_secret'] ? 'an' : 'aus' ?></span></summary>
      <?= $fail('zwei-faktor') ?>
      <p><?= $u['totp_secret'] ? 'Beim Anmelden fragen wir zusätzlich nach einem Code aus deiner App.' : 'Beim Anmelden fragen wir dann zusätzlich nach einem Code aus einer Authenticator-App. Ein gestohlenes Passwort allein reicht nicht mehr.' ?></p>
      <form method="post" action="/konto/zwei-faktor<?= $u['totp_secret'] ? '/aus' : '' ?>">
        <?= Csrf::field() . $current('mfa') ?>
        <button class="btn plain"><?= $u['totp_secret'] ? 'Ausschalten' : 'Einrichten' ?></button>
      </form>
    </details>
    <details<?= $open('passwort') ?>>
      <summary>Passwort ändern</summary>
      <?= $fail('passwort') ?>
      <form method="post" action="/konto/passwort">
        <?= Csrf::field() . $current('pw') ?>
        <div class="field"><label for="new-pw">Neues Passwort</label><input id="new-pw" name="password" type="password" maxlength="72" autocomplete="new-password" required data-reveal><p class="hint">Mindestens <?= Password::MIN ?> Zeichen.</p></div>
        <button class="btn plain">Passwort ändern</button>
      </form>
    </details>
    <details<?= $open('email') ?>>
      <summary>E-Mail-Adresse ändern</summary>
      <?= $fail('email') ?>
      <form method="post" action="/konto/email">
        <?= Csrf::field() ?>
        <div class="field"><label for="new-mail">Neue E-Mail-Adresse</label><input id="new-mail" name="email" type="email" maxlength="190" autocomplete="email" required></div>
        <?= $current('mail') ?>
        <button class="btn plain">Link an die neue Adresse schicken</button>
      </form>
    </details>
    <details>
      <summary>Angemeldete Geräte <span class="state"><?= count($sessions) ?></span></summary>
      <ul class="devices">
        <?php foreach ($sessions as $s): ?>
          <li><span><?= e(Session::device($s['user_agent'])) ?><small>zuletzt <?= View::date($s['last_seen_at'], 'd.m.Y H:i') ?></small></span>
            <?php if ($s['id_hash'] === $u['session_id']): ?><em>dieses Gerät</em><?php else: ?>
              <form method="post" action="/konto/geraete"><?= Csrf::field() ?><input type="hidden" name="session" value="<?= e($s['id_hash']) ?>"><button class="link">Abmelden</button></form>
            <?php endif ?></li>
        <?php endforeach ?>
      </ul>
      <?php if (count($sessions) > 1): ?><form method="post" action="/konto/geraete"><?= Csrf::field() ?><input type="hidden" name="session" value="others"><button class="btn plain">Alle anderen abmelden</button></form><?php endif ?>
    </details>
  </section>

  <section>
    <h2>Deine Daten</h2>
    <p><a href="/konto/daten">Alle gespeicherten Daten herunterladen</a> (JSON)</p>
    <details<?= $open('loeschen') ?>>
      <summary>Konto löschen</summary>
      <?= $fail('loeschen') ?>
      <p>Löscht dein Konto mit allen Highscores und Speicherpunkten sofort und endgültig. Dein Spielname bleibt noch 90 Tage gesperrt, damit ihn niemand übernimmt.</p>
      <form method="post" action="/konto/loeschen" data-confirm="Konto wirklich endgültig löschen?">
        <?= Csrf::field() . $current('del') ?>
        <button class="btn danger">Konto endgültig löschen</button>
      </form>
    </details>
  </section>
</div>
