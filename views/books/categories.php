<div class="page-head"><div><h1>Categories</h1><p class="muted">Organise the collection into shelves and subjects.</p></div></div>
<div class="two-col">
  <div class="card flush">
    <?php if (!$cats): ?><div class="empty sm"><p class="muted">No categories yet.</p></div><?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Name</th><th>Books</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td><a href="/books?category=<?= (int) $c['id'] ?>"><strong><?= e($c['name']) ?></strong></a></td>
          <td><?= (int) $c['n'] ?></td>
          <td class="actions"><form method="post" action="/categories/<?= (int) $c['id'] ?>/delete" data-confirm="Remove this category? Its books become uncategorised."><?= csrf_field() ?><button class="btn btn-danger-ghost btn-sm" type="submit">Remove</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>Add category</h3>
    <form method="post" action="/categories" class="form">
      <?= csrf_field() ?>
      <label class="field"><span>Name</span><input type="text" name="name" required maxlength="120" placeholder="e.g. Poetry"></label>
      <div><button class="btn btn-primary" type="submit"><?= icon('plus', 16) ?> Add</button></div>
    </form>
  </div>
</div>
