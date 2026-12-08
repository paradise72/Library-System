<?php $max = (int) setting('max_loans', 3); $overdue = 0; foreach ($active as $a) { if (loan_state($a) === 'overdue') $overdue++; } ?>
<div class="hero-banner">
  <div><h1>Hello, <?= e(explode(' ', $_user['name'])[0]) ?> 👋</h1><p>Ready for your next read? You can borrow up to <?= $max ?> books at a time.</p></div>
  <a href="/catalog" class="btn btn-light"><?= icon('search', 16) ?> Browse books</a>
</div>

<div class="stats">
  <div class="stat"><span class="stat-ico tone-info"><?= icon('book', 20) ?></span><div><strong><?= count($active) ?><small>/<?= $max ?></small></strong><span>Books on loan</span></div></div>
  <div class="stat"><span class="stat-ico tone-danger"><?= icon('alert', 20) ?></span><div><strong><?= $overdue ?></strong><span>Overdue</span></div></div>
  <div class="stat"><span class="stat-ico tone-warning"><?= icon('coin', 20) ?></span><div><strong><?= money($fines) ?></strong><span>Fines owed</span></div></div>
  <div class="stat"><span class="stat-ico tone-success"><?= icon('swap', 20) ?></span><div><strong><?= (int) $total ?></strong><span>Total borrowed</span></div></div>
</div>

<div class="section-head"><h2>Currently borrowed</h2><a href="/my-loans">View all →</a></div>
<?php if (!$active): ?>
  <div class="card"><div class="empty sm"><?= icon('book', 32) ?><p class="muted">You haven't borrowed anything yet.</p><a class="btn btn-primary" href="/catalog">Find a book</a></div></div>
<?php else: ?>
  <div class="loan-list">
  <?php foreach ($active as $l): $state = loan_state($l); $days = (int) floor((strtotime($l['due_at']) - time()) / 86400); ?>
    <div class="loan-item <?= $state === 'overdue' ? 'is-overdue' : '' ?>">
      <div class="mini-cover" style="<?= e(cover_style($l['title'])) ?>"></div>
      <div class="loan-info"><a href="/books/<?= (int) $l['book_id'] ?>"><strong><?= e($l['title']) ?></strong></a><span class="muted"><?= e($l['author']) ?></span>
        <span class="due <?= $state === 'overdue' ? 'text-danger' : '' ?>"><?= $state === 'overdue' ? 'Overdue by ' . overdue_days($l) . ' day(s) · fine so far ' . money(fine_for($l)) : 'Due ' . fmt_date($l['due_at']) . ($days >= 0 ? ' · ' . ($days === 0 ? 'today' : "in $days day(s)") : '') ?></span></div>
      <form method="post" action="/loans/<?= (int) $l['id'] ?>/return" data-confirm="Return this book now?"><?= csrf_field() ?><input type="hidden" name="back" value="/client"><button class="btn btn-ghost" type="submit">Return</button></form>
    </div>
  <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="section-head"><h2>New on the shelves</h2><a href="/catalog">Browse all →</a></div>
<div class="book-grid">
  <?php foreach ($fresh as $b): ?>
  <article class="book-card">
    <a href="/books/<?= (int) $b['id'] ?>" class="cover" style="<?= e(cover_style($b['title'])) ?>"><span class="cover-title"><?= e($b['title']) ?></span><span class="cover-author"><?= e($b['author']) ?></span></a>
    <div class="book-meta"><h3><a href="/books/<?= (int) $b['id'] ?>"><?= e($b['title']) ?></a></h3><p class="muted"><?= e($b['author']) ?></p><?= book_availability($b) ?></div>
  </article>
  <?php endforeach; ?>
</div>
