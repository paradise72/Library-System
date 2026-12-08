<?php $staff = in_array($_user['role'], STAFF, true); $out = (int) $book['total_copies'] - (int) $book['available_copies']; ?>
<div class="page-head">
  <div><a class="back" href="<?= $staff ? '/books' : '/catalog' ?>">← Back</a><h1><?= e($book['title']) ?></h1><p class="muted">by <?= e($book['author']) ?></p></div>
  <?php if ($staff): ?>
  <div class="head-actions">
    <a class="btn btn-ghost" href="/books/<?= (int) $book['id'] ?>/edit"><?= icon('edit', 16) ?> Edit</a>
    <?php if ((int) $book['is_active'] && (int) $book['available_copies'] > 0): ?>
      <a class="btn btn-primary" href="/lend?book=<?= (int) $book['id'] ?>"><?= icon('swap', 16) ?> Lend</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<div class="detail-grid">
  <div class="card detail-cover-card">
    <div class="cover cover-lg" style="<?= e(cover_style($book['title'])) ?>"><span class="cover-title"><?= e($book['title']) ?></span><span class="cover-author"><?= e($book['author']) ?></span></div>
    <div class="avail-box">
      <?= book_availability($book) ?>
      <div class="avail-num"><strong><?= (int) $book['available_copies'] ?></strong><span>of <?= (int) $book['total_copies'] ?> copies in library</span></div>
      <div class="meter"><span style="width: <?= $book['total_copies'] > 0 ? round($book['available_copies'] / $book['total_copies'] * 100) : 0 ?>%"></span></div>
    </div>
    <?php if ($_user['role'] === 'client'): ?>
      <?php if ($hasIt): ?>
        <a class="btn btn-ghost btn-block" href="/my-loans">You have this book</a>
      <?php elseif ((int) $book['available_copies'] > 0): ?>
        <form method="post" action="/books/<?= (int) $book['id'] ?>/borrow"><?= csrf_field() ?><button class="btn btn-primary btn-block" type="submit">Borrow this book</button></form>
        <small class="muted center">Loan period: <?= (int) setting('loan_days', 14) ?> days</small>
      <?php else: ?>
        <button class="btn btn-ghost btn-block" disabled>Currently unavailable</button>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div class="stack">
    <div class="card">
      <h3>Details</h3>
      <dl class="dl">
        <div><dt>Category</dt><dd><?= $book['category'] ? '<span class="chip">' . e($book['category']) . '</span>' : '—' ?></dd></div>
        <div><dt>ISBN</dt><dd><?= e($book['isbn'] ?: '—') ?></dd></div>
        <div><dt>Publisher</dt><dd><?= e($book['publisher'] ?: '—') ?></dd></div>
        <div><dt>Year</dt><dd><?= e($book['year'] ?: '—') ?></dd></div>
        <div><dt>Shelf location</dt><dd><?= e($book['shelf'] ?: '—') ?></dd></div>
        <?php if ($staff): ?><div><dt>Registered</dt><dd><?= fmt_date($book['created_at']) ?></dd></div><?php endif; ?>
      </dl>
      <?php if ($book['description']): ?><p class="desc"><?= nl2br(e($book['description'])) ?></p><?php endif; ?>
    </div>

    <?php if ($staff): ?>
    <div class="card">
      <div class="card-head"><h3>Availability &amp; tracking</h3></div>
      <p class="muted"><?= $out ?> on loan · <?= (int) $book['available_copies'] ?> on the shelf</p>
      <div class="btn-row">
        <form method="post" action="/books/<?= (int) $book['id'] ?>/toggle"><?= csrf_field() ?>
          <button class="btn btn-ghost" type="submit"><?= (int) $book['is_active'] ? 'Withdraw from circulation' : 'Return to circulation' ?></button></form>
        <form method="post" action="/books/<?= (int) $book['id'] ?>/delete" data-confirm="Delete this book permanently?"><?= csrf_field() ?>
          <button class="btn btn-danger-ghost" type="submit">Delete</button></form>
      </div>
    </div>

    <div class="card flush">
      <div class="card-head pad"><h3>Loan history</h3><span class="muted"><?= count($history) ?> record<?= count($history) === 1 ? '' : 's' ?></span></div>
      <?php if (!$history): ?>
        <div class="empty sm"><p class="muted">This book hasn't been borrowed yet.</p></div>
      <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Client</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($history as $l): ?>
          <tr>
            <td><strong><?= e($l['client_name']) ?></strong><small><?= e($l['client_email']) ?></small></td>
            <td><?= fmt_date($l['issued_at']) ?></td>
            <td><?= fmt_date($l['due_at']) ?></td>
            <td><?= fmt_date($l['returned_at']) ?></td>
            <td><?= loan_badge($l) ?></td>
            <td class="actions"><?php if ($l['returned_at'] === null): ?>
              <form method="post" action="/loans/<?= (int) $l['id'] ?>/return"><?= csrf_field() ?><input type="hidden" name="back" value="/books/<?= (int) $book['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit">Record return</button></form>
            <?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
