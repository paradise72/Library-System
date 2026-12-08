<div class="page-head"><div><h1>Users &amp; roles</h1><p class="muted">Create staff accounts and control who can access the system.</p></div>
  <a href="/admin/users/new" class="btn btn-primary"><?= icon('plus', 16) ?> Add user</a></div>
<form method="get" action="/admin/users" class="filters">
  <div class="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Search name or email"></div>
  <select name="role" aria-label="Role"><option value="">All roles</option>
    <?php foreach (['admin' => 'Administrators', 'librarian' => 'Librarians', 'client' => 'Clients'] as $k => $l): ?><option value="<?= $k ?>" <?= input('role') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn btn-primary" type="submit">Filter</button>
</form>
<div class="card flush">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): $me = (int) $u['id'] === (int) $_user['id']; ?>
      <tr>
        <td><div class="who"><span class="avatar"><?= e(initials($u['name'])) ?></span><div><strong><?= e($u['name']) ?><?= $me ? ' <span class="muted">(you)</span>' : '' ?></strong><small><?= e($u['email']) ?></small></div></div></td>
        <td><?= badge(role_label($u['role']), ['admin' => 'violet', 'librarian' => 'info', 'client' => 'neutral'][$u['role']] ?? 'neutral') ?></td>
        <td><?= (int) $u['active'] ? badge('Active', 'success') : badge('Inactive', 'danger') ?></td>
        <td><?= fmt_date($u['created_at']) ?></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="/admin/users/<?= (int) $u['id'] ?>/edit">Edit</a>
          <?php if (!$me): ?>
          <form method="post" action="/admin/users/<?= (int) $u['id'] ?>/toggle" data-confirm="<?= (int) $u['active'] ? 'Deactivate this user? They will be signed out and unable to log in.' : 'Reactivate this user?' ?>"><?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $u['active'] ? 'Deactivate' : 'Activate' ?></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__ . '/../partials/pagination.php'; ?>
