<?php $isNew = !(int) $book['id'];
$v = fn(string $k) => old($k, $book[$k] ?? ''); ?>
<div class="page-head">
  <div><a class="back" href="<?= $isNew ? '/books' : '/books/' . (int) $book['id'] ?>">← Back</a>
    <h1><?= $isNew ? 'Register a book' : 'Edit book' ?></h1>
    <p class="muted"><?= $isNew ? 'Add a new title and its copies to the library.' : 'Update details or adjust the number of copies.' ?></p></div>
</div>
<div class="card narrow-lg">
  <form method="post" action="<?= $isNew ? '/books' : '/books/' . (int) $book['id'] ?>" class="form">
    <?= csrf_field() ?>
    <div class="grid-2">
      <label class="field"><span>Title *</span><input type="text" name="title" value="<?= e($v('title')) ?>" required maxlength="255" autofocus></label>
      <label class="field"><span>Author *</span><input type="text" name="author" value="<?= e($v('author')) ?>" required maxlength="255"></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>ISBN</span><input type="text" name="isbn" value="<?= e($v('isbn')) ?>" maxlength="30"></label>
      <label class="field"><span>Publisher</span><input type="text" name="publisher" value="<?= e($v('publisher')) ?>" maxlength="190"></label>
      <label class="field"><span>Year</span><input type="number" name="year" value="<?= e($v('year')) ?>" min="1000" max="<?= (int) date('Y') + 1 ?>"></label>
    </div>
    <div class="grid-3">
      <label class="field"><span>Category</span>
        <select name="category_id"><option value="">Uncategorised</option>
          <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $v('category_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></label>
      <label class="field"><span>Shelf location</span><input type="text" name="shelf" value="<?= e($v('shelf')) ?>" placeholder="e.g. A1-02" maxlength="40"></label>
      <label class="field"><span>Total copies *</span><input type="number" name="total_copies" value="<?= e($v('total_copies')) ?>" min="1" max="999" required></label>
    </div>
    <label class="field"><span>Description</span><textarea name="description" rows="4"><?= e($v('description')) ?></textarea></label>
    <div class="btn-row">
      <button class="btn btn-primary" type="submit"><?= $isNew ? 'Register book' : 'Save changes' ?></button>
      <a class="btn btn-ghost" href="<?= $isNew ? '/books' : '/books/' . (int) $book['id'] ?>">Cancel</a>
    </div>
  </form>
</div>
