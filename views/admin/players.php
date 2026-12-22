<?php use Portal\{Csrf, Users, View}; $words = ['active' => 'aktiv', 'pending' => 'unbestätigt', 'blocked' => 'gesperrt']; ?>
<div class="wrap admin">
  <h1>Spieler</h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <form class="search" action="/admin/players"><label for="q">Name oder E-Mail-Adresse</label><div><input id="q" name="q" type="search" value="<?= e($q) ?>"><button class="btn plain">Suchen</button></div></form>
  <div class="table"><table class="players"><thead><tr><th>Spielname</th><th>E-Mail</th><th>Status</th><th>Rolle</th><th>Newsletter</th><th class="num">Einträge</th><th>Letzte Anmeldung</th><th></th></tr></thead><tbody>
    <?php foreach ($players as $p): ?>
      <?php $role = Users::role($p); $own = (int) $p['id'] === $me; $id = (int) $p['id']; $open = $id === $edit; ?>
      <tr id="p<?= $id ?>"><td class="arcade"><?= e($p['name']) ?></td><td><?= e($p['email']) ?></td><td><?= $words[$p['status']] ?></td>
        <td><?= $roles[$role] ?><?= Users::isAdminAddress($p['email']) ? ' <small>(admin_emails)</small>' : '' ?><?= $role === 'admin' && !$p['mfa'] ? ' <small>ohne Zwei-Faktor, noch kein Zugang</small>' : '' ?></td>
        <td><?= $p['newsletter'] ? 'ja' : 'nein' ?></td><td class="num"><?= e($p['scores']) ?></td><td><?= View::date($p['last_login_at'], 'd.m.Y H:i') ?></td>
        <?php // Without JavaScript the link opens the edit row through the address, with it the row opens in place ?>
        <td><a class="toggle" href="<?= e(View::query(['edit' => $open ? null : $id, 'm' => null])) ?>#p<?= $id ?>" data-edit-toggle="e<?= $id ?>" aria-controls="e<?= $id ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>">Ändern</a></td></tr>
      <tr class="edit" id="e<?= $id ?>"<?= $open ? '' : ' hidden' ?>><td colspan="8"><div class="edit-forms">
        <?php if ($p['status'] !== 'pending' && !$own): ?>
          <form method="post" action="/admin/players/<?= $id ?>"><?= Csrf::field() ?>
            <span class="label">Konto</span>
            <div class="row"><button class="btn plain" name="action" value="<?= $p['status'] === 'blocked' ? 'unblock' : 'block' ?>"><?= $p['status'] === 'blocked' ? 'Entsperren' : 'Sperren' ?></button></div>
          </form>
        <?php endif ?>
        <?php if (!$own): ?>
          <form method="post" action="/admin/players/<?= $id ?>"><?= Csrf::field() ?><input type="hidden" name="action" value="role">
            <label for="r<?= $id ?>">Rolle</label>
            <div class="row"><select id="r<?= $id ?>" name="role"><?php foreach ($roles as $value => $label): ?><option value="<?= $value ?>"<?= $value === $role ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select>
            <button class="btn plain">Rolle setzen</button></div>
          </form>
        <?php endif ?>
        <form method="post" action="/admin/players/<?= $id ?>"><?= Csrf::field() ?><input type="hidden" name="action" value="rename">
          <label for="n<?= $id ?>">Neuer Spielname</label>
          <div class="row"><input id="n<?= $id ?>" name="name" maxlength="10" required><button class="btn plain">Umbenennen</button></div>
        </form>
        <?php if (!$own): ?>
          <form method="post" action="/admin/players/<?= $id ?>" class="end"><?= Csrf::field() ?><input type="hidden" name="action" value="delete">
            <span class="label">Löschen</span>
            <div class="row"><button class="btn danger" data-confirm="Konto <?= e($p['name']) ?> endgültig löschen?">Konto löschen</button></div>
          </form>
        <?php endif ?>
      </div></td></tr>
    <?php endforeach ?>
  </tbody></table></div>
  <?php if (!$players): ?><p>Keine Treffer.</p><?php endif ?>
  <p class="hint">Tester sehen auch Spiele, die unter <a href="/admin/games">Spiele</a> für Tester freigeschaltet sind. Admins dürfen alles, die Verwaltung aber nur mit Zwei-Faktor-Anmeldung. Die eigene Admin-Rolle kann nur ein anderer Admin wegnehmen, das eigene Konto nur ein anderer Admin sperren oder löschen.</p>
</div>
