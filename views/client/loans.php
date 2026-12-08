<div class="page-head"><div><h1>My loans</h1><p class="muted">Your borrowing history, due dates and fines.</p></div><a href="/catalog" class="btn btn-primary"><?= icon('search', 16) ?> Borrow more</a></div>
<div class="card flush">
<?php if (!$loans): ?>
  <div class="empty"><?= icon('swap', 36) ?><h3>No loans yet</h3><p class="muted">Books you borrow will show up here.</p><a class="btn btn-primary" href="/catalog">Browse books</a></div>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Fine</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($loans as $l): $fine = $l['returned_at'] ? (float) $l['fine_amount'] : fine_for($l); ?>
      <tr>
        <td><a class="cell-main" href="/books/<?= (int) $l['book_id'] ?>"><strong><?= e($l['title']) ?></strong></a><small><?= e($l['author']) ?></small></td>
        <td><?= fmt_date($l['issued_at']) ?></td>
        <td><?= fmt_date($l['due_at']) ?></td>
        <td><?= fmt_date($l['returned_at']) ?></td>
        <td><?php if ($fine > 0): ?><span class="text-danger"><?= money($fine) ?></span> <?= $l['returned_at'] ? ((int) $l['fine_paid'] ? badge('Paid', 'success') : badge('Unpaid', 'warning')) : '' ?><?php else: ?><span class="muted">—</span><?php endif; ?></td>
        <td><?= loan_badge($l) ?></td>
        <td class="actions"><?php if ($l['returned_at'] === null): ?>
          <form method="post" action="/loans/<?= (int) $l['id'] ?>/return" data-confirm="Return this book now?"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Return</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div>
<p class="muted note">Unpaid fines are settled at the library desk. Late fee: <?= money(setting('fine_per_day', '0.50')) ?> per day.</p>
