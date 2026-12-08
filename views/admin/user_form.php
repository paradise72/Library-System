<?php $isNew = !(int) $u['id']; $v = fn(string $k) => old($k, $u[$k] ?? ''); ?>
<div class="page-head"><div><a class="back" href="/admin/users">← Back</a><h1><?= $isNew ? 'Add user' : 'Edit user' ?></h1></div></div>
<div class="card narrow">
  <form method="post" action="<?= $isNew ? '/admin/users' : '/admin/users/' . (int) $u['id'] ?>" class="form">
    <?= csrf_field() ?>
    <label class="field"><span>Full name *</span><input type="text" name="name" value="<?= e($v('name')) ?>" required autofocus></label>
    <label class="field"><span>Email *</span><input type="email" name="email" value="<?= e($v('email')) ?>" required></label>
    <div class="grid-2">
      <label class="field"><span>Phone</span><input type="tel" name="phone" value="<?= e($v('phone')) ?>"></label>
      <label class="field"><span>Role *</span>
        <select name="role">
          <?php foreach (['client' => 'Client', 'librarian' => 'Librarian', 'admin' => 'Administrator'] as $k => $l): ?>
            <option value="<?= $k ?>" <?= $v('role') === $k ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select></label>
    </div>
    <label class="field"><span><?= $isNew ? 'Password *' : 'New password' ?></span>
      <input type="password" name="password" minlength="8" <?= $isNew ? 'required' : '' ?> autocomplete="new-password" placeholder="<?= $isNew ? 'At least 8 characters' : 'Leave blank to keep current' ?>"></label>
    <div class="role-help">
      <p><strong>Client</strong> — browse, borrow and return books.</p>
      <p><strong>Librarian</strong> — manage books, lend, record returns and transactions.</p>
      <p><strong>Administrator</strong> — everything above, plus users, settings and the activity log.</p>
    </div>
    <div class="btn-row"><button class="btn btn-primary" type="submit"><?= $isNew ? 'Create user' : 'Save changes' ?></button><a class="btn btn-ghost" href="/admin/users">Cancel</a></div>
  </form>
</div>
