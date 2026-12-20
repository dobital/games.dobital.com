<?php use Portal\{Csrf, Db, Invites, Lang, View}; $now = Db::time(); ?>
<div class="wrap admin">
  <h1>Einladungen</h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <?php if (!empty($error)): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/admin/einladungen" class="invite">
    <?= Csrf::field() ?>
    <div class="field"><label for="email">E-Mail-Adresse</label><input id="email" name="email" type="email" maxlength="190" value="<?= e($old['email']) ?>" required <?= $error ? 'aria-invalid="true"' : '' ?>></div>
    <div class="field"><label for="lang">Sprache der Einladung</label>
      <select id="lang" name="lang"><?php foreach (Lang::NAMES as $code => $name): ?><option value="<?= $code ?>"<?= $old['lang'] === $code ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="message">Persönliche Zeile <span class="soft">(freiwillig)</span></label>
      <textarea id="message" name="message" rows="2" maxlength="<?= Invites::MESSAGE_MAX ?>" aria-describedby="message-hint"><?= e($old['message']) ?></textarea>
      <p id="message-hint" class="hint">Steht in der E-Mail über dem Link, zum Beispiel „Hier ist dein Zugang für den Test.“</p></div>
    <p class="hint">Lade nur Leute ein, die mit der E-Mail rechnen. Der Link gilt <?= Invites::DAYS ?> Tage und bestätigt zugleich die Adresse. Ungenutzte Einladungen löschen wir nach <?= Invites::KEEP_DAYS ?> Tagen.</p>
    <p><button class="btn" name="action" value="einladen">Einladung schicken</button></p>
  </form>

  <h2>Registrierung</h2>
  <form method="post" action="/admin/einladungen" class="switch">
    <?= Csrf::field() ?>
    <?php if ($open): ?>
      <p><span class="state on">offen</span> Jeder kann ein Konto anlegen.</p>
      <button class="btn plain" name="action" value="schliessen">Nur noch mit Einladung</button>
    <?php else: ?>
      <p><span class="state">nur mit Einladung</span> Neue Konten gibt es nur über einen Einladungslink. Spielen geht weiter ohne Konto, Anmelden wie gewohnt.</p>
      <button class="btn plain" name="action" value="oeffnen">Für alle öffnen</button>
    <?php endif ?>
  </form>

  <h2>Verschickt</h2>
  <?php if ($invites): ?>
  <div class="table"><table><thead><tr><th>Eingeladen</th><th>Verschickt</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($invites as $i): $accepted = $i['accepted_at'] !== null; ?>
      <tr><td><?= $accepted ? '<span class="arcade">' . e($i['player']) . '</span>' : e($i['email']) ?>
          <br><span class="soft"><?= e(Lang::NAMES[$i['lang']] ?? $i['lang']) ?><?= $i['admin'] !== null ? ', von ' . e($i['admin']) : '' ?></span></td>
        <td><?= View::date($i['created_at'], 'd.m.Y') ?></td>
        <td><?php if ($accepted): ?><span class="state on">angenommen</span> <?= View::date($i['accepted_at'], 'd.m.Y') ?>
          <?php elseif ($i['expires_at'] <= $now): ?><span class="state">abgelaufen</span>
          <?php else: ?>offen bis <?= View::date($i['expires_at'], 'd.m.Y') ?><?php endif ?></td>
        <td><?php if (!$accepted): ?><form method="post" action="/admin/einladungen/<?= e($i['id']) ?>" class="row-actions">
          <?= Csrf::field() ?>
          <button class="link" name="action" value="erneut">Erneut schicken</button>
          <button class="link danger" name="action" value="zurueckziehen" data-confirm="Einladung an <?= e($i['email']) ?> zurückziehen? Der Link gilt dann nicht mehr.">Zurückziehen</button>
        </form><?php endif ?></td></tr>
    <?php endforeach ?>
  </tbody></table></div>
  <?php else: ?><p>Noch keine Einladungen verschickt.</p><?php endif ?>
</div>
