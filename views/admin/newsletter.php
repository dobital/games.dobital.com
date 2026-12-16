<?php use Portal\{Csrf, View}; $draft = $issue['status'] === 'draft'; ?>
<div class="wrap admin">
  <h1><?= e($issue['subject'] ?: 'Neue Ausgabe') ?></h1>
  <?= View::render('admin/nav', ['notice' => $notice]) ?>
  <?php if (!empty($error)): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <?php if ($draft): ?>
  <form method="post" action="/admin/newsletter/<?= e($issue['id'] ?? 'neu') ?>" class="editor">
    <?= Csrf::field() ?>
    <div class="field"><label for="subject">Betreff</label><input id="subject" name="subject" maxlength="150" value="<?= e($issue['subject']) ?>" required></div>
    <div class="field"><label for="body">Text</label><textarea id="body" name="body" rows="16" required aria-describedby="body-hint"><?= e($issue['body']) ?></textarea>
      <p id="body-hint" class="hint"># Überschrift, **fett**, - Listenpunkt, [Linktext](https://…). {{name}} wird zum Spielnamen. Der Abmeldelink kommt von selbst dazu.</p></div>
    <p class="actions"><button class="btn plain" name="action" value="speichern">Speichern und Vorschau</button>
      <button class="btn plain" name="action" value="test">Test an mich schicken</button>
      <?php if ($issue['id']): ?><button class="link danger" name="action" value="loeschen" data-confirm="Diesen Entwurf löschen?">Entwurf löschen</button><?php endif ?></p>
    <fieldset class="send"><legend>Verschicken</legend>
      <label class="check"><input type="checkbox" name="sure" value="1"> <span>An alle <?= View::number($recipients) ?> Empfänger. Das lässt sich nicht zurückholen.</span></label>
      <button class="btn" name="action" value="senden">Newsletter verschicken</button>
    </fieldset>
  </form>
  <?php else: ?>
    <p><?= e($issue['sent']) ?> von <?= e($issue['recipients']) ?> verschickt<?= $issue['skipped'] ? ', ' . e($issue['skipped']) . ' inzwischen abgemeldet' : '' ?><?= $issue['failed'] ? ', ' . e($issue['failed']) . ' fehlgeschlagen' : '' ?>.</p>
  <?php endif ?>
  <h2>Vorschau</h2>
  <div class="mail-preview"><?= preg_replace('/ style="[^"]*"/', '', $preview) ?></div>
</div>
