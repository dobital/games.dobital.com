<?php use Portal\{Csrf, Users, View}; $words = ['active' => 'aktiv', 'pending' => 'unbestätigt', 'blocked' => 'gesperrt']; ?>
<div class="wrap admin">
  <h1>Spieler</h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <form class="search" action="/admin/players"><label for="q">Name oder E-Mail-Adresse</label><div><input id="q" name="q" type="search" value="<?= e($q) ?>"><button class="btn plain">Suchen</button></div></form>
  <div class="table"><table><thead><tr><th>Spielname</th><th>E-Mail</th><th>Status</th><th>Rolle</th><th>Newsletter</th><th class="num">Einträge</th><th>Letzte Anmeldung</th><th></th></tr></thead><tbody>
    <?php foreach ($players as $p): ?>
      <?php $role = Users::role($p); $own = (int) $p['id'] === $me; ?>
      <tr><td class="arcade"><?= e($p['name']) ?></td><td><?= e($p['email']) ?></td><td><?= $words[$p['status']] ?></td>
        <td><?= $roles[$role] ?><?= Users::isAdminAddress($p['email']) ? ' <small>(admin_emails)</small>' : '' ?><?= $role === 'admin' && !$p['mfa'] ? ' <small>ohne Zwei-Faktor, noch kein Zugang</small>' : '' ?></td>
        <td><?= $p['newsletter'] ? 'ja' : 'nein' ?></td><td class="num"><?= e($p['scores']) ?></td><td><?= View::date($p['last_login_at'], 'd.m.Y H:i') ?></td>
        <td><details class="menu"><summary>Ändern</summary><form method="post" action="/admin/players/<?= e($p['id']) ?>">
          <?= Csrf::field() ?>
          <?php if ($p['status'] !== 'pending'): ?><button class="btn plain" name="action" value="<?= $p['status'] === 'blocked' ? 'unblock' : 'block' ?>"><?= $p['status'] === 'blocked' ? 'Entsperren' : 'Sperren' ?></button><?php endif ?>
          <?php if (!$own): ?>
            <label for="r<?= e($p['id']) ?>">Rolle</label><select id="r<?= e($p['id']) ?>" name="role"><?php foreach ($roles as $value => $label): ?><option value="<?= $value ?>"<?= $value === $role ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select>
            <button class="btn plain" name="action" value="role">Rolle setzen</button>
          <?php endif ?>
          <label for="n<?= e($p['id']) ?>">Neuer Spielname</label><input id="n<?= e($p['id']) ?>" name="name" maxlength="10">
          <button class="btn plain" name="action" value="rename">Umbenennen</button>
          <button class="btn danger" name="action" value="delete" data-confirm="Konto <?= e($p['name']) ?> endgültig löschen?">Konto löschen</button>
        </form></details></td></tr>
    <?php endforeach ?>
  </tbody></table></div>
  <?php if (!$players): ?><p>Keine Treffer.</p><?php endif ?>
  <p class="hint">Tester sehen auch Spiele, die noch nicht veröffentlicht sind. Admins dürfen alles, die Verwaltung aber nur mit Zwei-Faktor-Anmeldung. Die eigene Admin-Rolle kann nur ein anderer Admin wegnehmen.</p>
</div>
