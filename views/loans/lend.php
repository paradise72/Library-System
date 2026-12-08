<div class="page-head"><div><h1>Lend a book</h1><p class="muted">Issue an available copy to a client. Due date is set automatically (<?= (int) setting('loan_days', 14) ?> days).</p></div></div>
<div class="card narrow-lg">
<?php if (!$clients || !$books): ?>
  <div class="empty sm"><p class="muted"><?= !$clients ? 'There are no active clients yet.' : 'No books are available to lend right now.' ?></p></div>
<?php else: ?>
  <form method="post" action="/lend" class="form">
    <?= csrf_field() ?>
    <div class="grid-2">
      <div class="field">
        <span>Client</span>
        <input type="search" class="mini-filter" data-filter="#clientSel" placeholder="Filter clients…">
        <select name="user_id" id="clientSel" size="7" required>
          <?php foreach ($clients as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $pre_user === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> — <?= e($c['email']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <span>Book</span>
        <input type="search" class="mini-filter" data-filter="#bookSel" placeholder="Filter books…">
        <select name="book_id" id="bookSel" size="7" required>
          <?php foreach ($books as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= $pre_book === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['title']) ?> — <?= e($b['author']) ?> (<?= (int) $b['available_copies'] ?> left)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="btn-row"><button class="btn btn-primary" type="submit"><?= icon('swap', 16) ?> Issue book</button><a class="btn btn-ghost" href="/transactions">Cancel</a></div>
  </form>
<?php endif; ?>
</div>
