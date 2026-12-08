<div class="page-head">
  <div><h1>Books</h1><p class="muted">Register, track and manage availability of every title.</p></div>
  <a href="/books/new" class="btn btn-primary"><?= icon('plus', 16) ?> Register book</a>
</div>

<form method="get" action="/books" class="filters">
  <div class="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Search title, author or ISBN"></div>
  <select name="category" aria-label="Category">
    <option value="">All categories</option>
    <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) input('category', '0') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="availability" aria-label="Availability">
    <option value="">Any status</option>
    <option value="available" <?= input('availability') === 'available' ? 'selected' : '' ?>>Available</option>
    <option value="out" <?= input('availability') === 'out' ? 'selected' : '' ?>>All copies out</option>
    <option value="withdrawn" <?= input('availability') === 'withdrawn' ? 'selected' : '' ?>>Withdrawn</option>
  </select>
  <button class="btn btn-primary" type="submit">Filter</button>
</form>

<div class="card flush">
<?php if (!$books): ?>
  <div class="empty"><?= icon('book', 36) ?><h3>No books match</h3><p class="muted">Register a new book or adjust your filters.</p></div>
<?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Title</th><th>Category</th><th>Shelf</th><th>Copies</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($books as $b): ?>
      <tr>
        <td><a class="cell-main" href="/books/<?= (int) $b['id'] ?>"><strong><?= e($b['title']) ?></strong></a><small><?= e($b['author']) ?><?= $b['isbn'] ? ' · ' . e($b['isbn']) : '' ?></small></td>
        <td><?= $b['category'] ? '<span class="chip">' . e($b['category']) . '</span>' : '<span class="muted">—</span>' ?></td>
        <td><?= e($b['shelf'] ?: '—') ?></td>
        <td><strong><?= (int) $b['available_copies'] ?></strong> <span class="muted">/ <?= (int) $b['total_copies'] ?></span></td>
        <td><?= book_availability($b) ?></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="/books/<?= (int) $b['id'] ?>">Track</a>
          <a class="btn btn-ghost btn-sm" href="/books/<?= (int) $b['id'] ?>/edit">Edit</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../partials/pagination.php'; ?>
