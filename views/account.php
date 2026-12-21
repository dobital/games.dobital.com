<?php
use Portal\{Csrf, Newsletter, Password, Session, View};
$open = fn (string $s): string => $section === $s ? ' open' : '';
$fail = fn (string $s): string => $section === $s && $error ? '<p class="error" role="alert">' . e($error) . '</p>' : '';
$current = fn (string $id): string => '<div class="field"><label for="cur-' . $id . '">' . e(t('Aktuelles Passwort')) . '</label><input id="cur-' . $id . '" name="current" type="password" autocomplete="current-password" required></div>';
?>
<div class="wrap account">
  <header class="account-head">
    <h1 class="arcade"><?= e($u['name']) ?></h1>
    <p><?= e(t('{email}, dabei seit {date}', ['email' => $u['email'], 'date' => View::date($u['verified_at'])])) ?></p>
    <?php if ($message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endif ?>
  </header>

  <section>
    <h2><?= e(t('Deine Ergebnisse')) ?></h2>
    <?php if (!$best): ?>
      <p><?= t('Noch keine. {link}Such dir ein Spiel aus{/link}, dein bestes Ergebnis steht dann hier.', ['link' => '<a href="/">', '/link' => '</a>']) ?></p>
    <?php else: ?>
      <div class="table"><table>
        <thead><tr><th><?= e(t('Spiel')) ?></th><th class="num"><?= e(t('Bestes Ergebnis')) ?></th><th class="num"><?= e(t('Höchstes Level')) ?></th><th class="num"><?= e(t('Gespielt')) ?></th></tr></thead>
        <tbody><?php foreach ($best as $b): ?>
          <tr><td><a href="/games/<?= e($b['game']) ?>"><?= e($games[$b['game']]['title'] ?? $b['game']) ?></a></td><td class="num arcade"><?= View::number((int) $b['score']) ?></td><td class="num"><?= e($b['level']) ?></td><td class="num"><?= e($b['runs']) ?>×</td></tr>
        <?php endforeach ?></tbody>
      </table></div>
    <?php endif ?>
  </section>

  <?php if ($saves): ?>
  <section>
    <h2><?= e(t('Speicherpunkte')) ?></h2>
    <div class="table"><table>
      <thead><tr><th><?= e(t('Spiel')) ?></th><th><?= e(t('Platz')) ?></th><th class="num"><?= e(t('Level')) ?></th><th class="num"><?= e(t('Punkte')) ?></th><th><?= e(t('Gespeichert')) ?></th><th></th></tr></thead>
      <tbody><?php foreach ($saves as $s): ?>
        <tr><td><?= e($games[$s['game']]['title'] ?? $s['game']) ?></td><td><?= e($s['slot']) ?></td><td class="num"><?= e($s['level']) ?></td><td class="num arcade"><?= View::number((int) $s['score']) ?></td><td><?= View::date($s['created_at'], 'datetime') ?></td>
          <td><form method="post" action="/account/delete-save" data-confirm="<?= e(t('Diesen Speicherpunkt löschen?')) ?>"><?= Csrf::field() ?><input type="hidden" name="game" value="<?= e($s['game']) ?>"><input type="hidden" name="slot" value="<?= e($s['slot']) ?>"><button class="link danger"><?= e(t('Löschen')) ?></button></form></td></tr>
      <?php endforeach ?></tbody>
    </table></div>
  </section>
  <?php endif ?>

  <section>
    <h2><?= e(t('Newsletter')) ?></h2>
    <form method="post" action="/account/newsletter">
      <?= Csrf::field() ?>
      <?php if ($u['newsletter']): ?>
        <p><?= e(t('Du bekommst den Newsletter an {email}.', ['email' => $u['email']])) ?></p>
        <button class="btn plain"><?= e(t('Newsletter abbestellen')) ?></button>
      <?php else: ?>
        <p><?= e(Newsletter::wording()) ?></p>
        <input type="hidden" name="newsletter" value="1"><button class="btn plain"><?= e(t('Newsletter bestellen')) ?></button>
      <?php endif ?>
    </form>
  </section>

  <section>
    <h2><?= e(t('Sicherheit')) ?></h2>
    <details<?= $open('two-factor') ?>>
      <summary><?= e(t('Zwei-Faktor-Anmeldung')) ?> <span class="state <?= $u['totp_secret'] ? 'on' : '' ?>"><?= e($u['totp_secret'] ? t('an') : t('aus')) ?></span></summary>
      <?= $fail('two-factor') ?>
      <p><?= e($u['totp_secret'] ? t('Beim Anmelden fragen wir zusätzlich nach einem Code aus deiner App.') : t('Beim Anmelden fragen wir dann zusätzlich nach einem Code aus einer Authenticator-App. Ein gestohlenes Passwort allein reicht nicht mehr.')) ?></p>
      <form method="post" action="/account/two-factor<?= $u['totp_secret'] ? '/disable' : '' ?>">
        <?= Csrf::field() . $current('mfa') ?>
        <button class="btn plain"><?= e($u['totp_secret'] ? t('Ausschalten') : t('Einrichten')) ?></button>
      </form>
    </details>
    <details<?= $open('password') ?>>
      <summary><?= e(t('Passwort ändern')) ?></summary>
      <?= $fail('password') ?>
      <form method="post" action="/account/password">
        <?= Csrf::field() . $current('pw') ?>
        <div class="field"><label for="new-pw"><?= e(t('Neues Passwort')) ?></label><input id="new-pw" name="password" type="password" minlength="<?= Password::MIN ?>" maxlength="72" autocomplete="new-password" required data-reveal><p class="hint"><?= e(t('Mindestens {n} Zeichen.', ['n' => Password::MIN])) ?></p></div>
        <div class="field"><label for="new-pw2"><?= e(t('Neues Passwort wiederholen')) ?></label><input id="new-pw2" name="password_repeat" type="password" maxlength="72" autocomplete="new-password" required data-reveal data-match="new-pw" data-mismatch="<?= e(t('Die beiden neuen Passwörter stimmen nicht überein.')) ?>"></div>
        <button class="btn plain"><?= e(t('Passwort ändern')) ?></button>
      </form>
    </details>
    <details<?= $open('email') ?>>
      <summary><?= e(t('E-Mail-Adresse ändern')) ?></summary>
      <?= $fail('email') ?>
      <form method="post" action="/account/email">
        <?= Csrf::field() ?>
        <div class="field"><label for="new-mail"><?= e(t('Neue E-Mail-Adresse')) ?></label><input id="new-mail" name="email" type="email" maxlength="190" autocomplete="email" required></div>
        <?= $current('mail') ?>
        <button class="btn plain"><?= e(t('Link an die neue Adresse schicken')) ?></button>
      </form>
    </details>
    <details>
      <summary><?= e(t('Angemeldete Geräte')) ?> <span class="state"><?= count($sessions) ?></span></summary>
      <ul class="devices">
        <?php foreach ($sessions as $s): ?>
          <li><span><?= e(Session::device($s['user_agent'])) ?><small><?= e(t('zuletzt {date}', ['date' => View::date($s['last_seen_at'], 'datetime')])) ?></small></span>
            <?php if ($s['id_hash'] === $u['session_id']): ?><em><?= e(t('dieses Gerät')) ?></em><?php else: ?>
              <form method="post" action="/account/devices"><?= Csrf::field() ?><input type="hidden" name="session" value="<?= e($s['id_hash']) ?>"><button class="link"><?= e(t('Abmelden')) ?></button></form>
            <?php endif ?></li>
        <?php endforeach ?>
      </ul>
      <?php if (count($sessions) > 1): ?><form method="post" action="/account/devices"><?= Csrf::field() ?><input type="hidden" name="session" value="others"><button class="btn plain"><?= e(t('Alle anderen abmelden')) ?></button></form><?php endif ?>
    </details>
  </section>

  <section>
    <h2><?= e(t('Deine Daten')) ?></h2>
    <p><a href="/account/data"><?= e(t('Alle gespeicherten Daten herunterladen')) ?></a> (JSON)</p>
    <details<?= $open('delete') ?>>
      <summary><?= e(t('Konto löschen')) ?></summary>
      <?= $fail('delete') ?>
      <p><?= e(t('Löscht dein Konto mit allen Highscores und Speicherpunkten sofort und endgültig. Dein Spielname bleibt noch 90 Tage gesperrt, damit ihn niemand übernimmt.')) ?></p>
      <form method="post" action="/account/delete" data-confirm="<?= e(t('Konto wirklich endgültig löschen?')) ?>">
        <?= Csrf::field() . $current('del') ?>
        <button class="btn danger"><?= e(t('Konto endgültig löschen')) ?></button>
      </form>
    </details>
  </section>
</div>
