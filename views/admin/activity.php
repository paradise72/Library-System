<div class="page-head"><div><h1>Activity log</h1><p class="muted">An audit trail of who did what.</p></div></div>
<div class="card flush">
<?php if (!$log): ?><div class="empty sm"><p class="muted">No activity recorded yet.</p></div><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
    <tbody>
    <?php foreach ($log as $a): ?>
      <tr><td class="nowrap muted"><?= fmt_datetime($a['created_at']) ?></td><td><strong><?= e($a['name'] ?? 'System') ?></strong></td><td><code><?= e($a['action']) ?></code></td><td><?= e($a['details']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../partials/pagination.php'; ?>
