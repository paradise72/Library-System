<div class="page-head"><div><h1>My profile</h1><p class="muted">Manage your details and password.</p></div></div>
<div class="card narrow">
  <form method="post" action="/profile" class="form">
    <?= csrf_field() ?>
    <div class="profile-id">
      <span class="avatar lg"><?= e(initials($_user['name'])) ?></span>
      <div><strong><?= e($_user['email']) ?></strong><br><?= badge(role_label($_user['role']), 'info') ?></div>
    </div>
    <label class="field"><span>Full name</span><input type="text" name="name" value="<?= e($_user['name']) ?>" required></label>
    <label class="field"><span>Phone</span><input type="tel" name="phone" value="<?= e($_user['phone'] ?? '') ?>"></label>
    <hr>
    <h3>Change password</h3>
    <small class="muted">Leave blank to keep your current password.</small>
    <label class="field"><span>Current password</span><input type="password" name="current_password" autocomplete="current-password"></label>
    <div class="grid-2">
      <label class="field"><span>New password</span><input type="password" name="password" minlength="8" autocomplete="new-password"></label>
      <label class="field"><span>Confirm</span><input type="password" name="password_confirm" minlength="8" autocomplete="new-password"></label>
    </div>
    <div><button class="btn btn-primary" type="submit">Save changes</button></div>
  </form>
</div>
