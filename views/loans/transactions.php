<?php $st = input('status'); $back = strtok($_SERVER['REQUEST_URI'], '#'); ?>
<div class="page-head">
  <div><h1>Transactions</h1><p class="muted">Every loan, return and fine in one ledger.</p></div>
  <a href="/lend" class="btn btn-primary"><?= icon('plus', 16) ?> Lend a book</a>
</div>

<div class="tabs">
  <?php foreach (['' => 'All', 'active' => 'On loan', 'overdue' => 'Overdue', 'returned' => 'Returned', 'fines' => 'Unpaid fines'] as $k => $label): ?>
    <a class="tab<?= $st === (string) $k ? ' active' : '' ?>" href="/transactions<?= $k !== '' ? '?status=' . $k : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<form method="get" action="/transactions" class="filters">
  <input type="hidden" name="status" value="<?= e($st) ?>">
  <div class="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Search book, client name or email"></div>
  <button class="btn btn-primary" type="submit">Search</button>
</form>

<div class="card flush">
<?php if (!$loans): ?>
  <div class="empty"><?= icon('swap', 36) ?><h3>No transactions</h3><p class="muted">Nothing matches this view yet.</p></div>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>#</th><th>Book</th><th>Client</th><th>Issued</th><th>Due</th><th>Returned</th><th>Fine</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($loans as $l):
        $fine = $l['returned_at'] ? (float) $l['fine_amount'] : fine_for($l); ?>
      <tr>
        <td class="muted"><?= (int) $l['id'] ?></td>
        <td><a class="cell-main" href="/books/<?= (int) $l['book_id'] ?>"><strong><?= e($l['title']) ?></strong></a><small><?= e($l['author']) ?></small></td>
        <td><strong><?= e($l['client_name']) ?></strong><small><?= e($l['client_email']) ?></small></td>
        <td><?= fmt_date($l['issued_at']) ?></td>
        <td><?= fmt_date($l['due_at']) ?></td>
        <td><?= fmt_date($l['returned_at']) ?></td>
        <td><?php if ($fine > 0): ?><span class="<?= !$l['returned_at'] || !(int) $l['fine_paid'] ? 'text-danger' : 'muted' ?>"><?= money($fine) ?></span><?= $l['returned_at'] && (int) $l['fine_paid'] ? ' ' . badge('Paid', 'success') : '' ?><?php else: ?><span class="muted">—</span><?php endif; ?></td>
        <td><?= loan_badge($l) ?></td>
        <td class="actions">
          <?php if ($l['returned_at'] === null): ?>
            <form method="post" action="/loans/<?= (int) $l['id'] ?>/return"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="btn btn-ghost btn-sm" type="submit">Record return</button></form>
          <?php elseif ((float) $l['fine_amount'] > 0 && !(int) $l['fine_paid']): ?>
            <form method="post" action="/loans/<?= (int) $l['id'] ?>/fine-paid"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('coin', 14) ?> Mark paid</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../partials/pagination.php'; ?>
