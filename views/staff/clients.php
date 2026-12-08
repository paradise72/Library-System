<div class="page-head"><div><h1>Clients</h1><p class="muted">Library members and what they currently hold.</p></div></div>
<form method="get" action="/clients" class="filters">
  <div class="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Search name or email"></div>
  <button class="btn btn-primary" type="submit">Search</button>
</form>
<div class="card flush">
<?php if (!$clients): ?><div class="empty"><?= icon('users', 36) ?><h3>No clients found</h3></div><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Client</th><th>Phone</th><th>On loan</th><th>Overdue</th><th>Joined</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($clients as $c): ?>
      <tr>
        <td><div class="who"><span class="avatar"><?= e(initials($c['name'])) ?></span><div><strong><?= e($c['name']) ?></strong><small><?= e($c['email']) ?></small></div></div></td>
        <td><?= e($c['phone'] ?: '—') ?></td>
        <td><?= (int) $c['on_loan'] ?></td>
        <td><?= (int) $c['overdue'] > 0 ? '<span class="text-danger">' . (int) $c['overdue'] . '</span>' : '0' ?></td>
        <td><?= fmt_date($c['created_at']) ?><?= !(int) $c['active'] ? ' ' . badge('Inactive') : '' ?></td>
        <td class="actions"><a class="btn btn-ghost btn-sm" href="/transactions?client=<?= (int) $c['id'] ?>">History</a><?php if ((int) $c['active']): ?> <a class="btn btn-ghost btn-sm" href="/lend?client=<?= (int) $c['id'] ?>">Lend</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div>
