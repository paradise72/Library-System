<div class="page-head">
  <div><h1>Browse books</h1><p class="muted">Find your next read and borrow it in one click.</p></div>
</div>

<form method="get" action="/catalog" class="filters">
  <div class="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Search title, author or ISBN"></div>
  <select name="category" aria-label="Category">
    <option value="">All categories</option>
    <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) input('category', '0') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="availability" aria-label="Availability">
    <option value="">Any availability</option>
    <option value="available" <?= input('availability') === 'available' ? 'selected' : '' ?>>Available now</option>
    <option value="out" <?= input('availability') === 'out' ? 'selected' : '' ?>>All copies out</option>
  </select>
  <button class="btn btn-primary" type="submit">Search</button>
</form>

<?php if (!$books): ?>
  <div class="empty"><?= icon('book', 36) ?><h3>No books found</h3><p class="muted">Try a different search or clear the filters.</p><a href="/catalog" class="btn btn-ghost">Clear filters</a></div>
<?php else: ?>
<div class="book-grid">
  <?php foreach ($books as $b): $avail = (int) $b['available_copies'] > 0; ?>
  <article class="book-card">
    <a href="/books/<?= (int) $b['id'] ?>" class="cover" style="<?= e(cover_style($b['title'])) ?>" aria-label="<?= e($b['title']) ?>">
      <span class="cover-title"><?= e($b['title']) ?></span>
      <span class="cover-author"><?= e($b['author']) ?></span>
    </a>
    <div class="book-meta">
      <?php if ($b['category']): ?><span class="chip"><?= e($b['category']) ?></span><?php endif; ?>
      <h3><a href="/books/<?= (int) $b['id'] ?>"><?= e($b['title']) ?></a></h3>
      <p class="muted"><?= e($b['author']) ?></p>
      <div class="book-foot">
        <?= $avail ? badge($b['available_copies'] . ' of ' . $b['total_copies'] . ' available', 'success') : badge('All copies out', 'warning') ?>
      </div>
      <?php if ($_user['role'] === 'client'): ?>
        <?php if (in_array($b['id'], $mine)): ?>
          <button class="btn btn-ghost btn-block" disabled>You have this</button>
        <?php elseif ($avail): ?>
          <form method="post" action="/books/<?= (int) $b['id'] ?>/borrow">
            <?= csrf_field() ?><button class="btn btn-primary btn-block" type="submit">Borrow</button>
          </form>
        <?php else: ?>
          <button class="btn btn-ghost btn-block" disabled>Unavailable</button>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
