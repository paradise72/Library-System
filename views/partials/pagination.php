<?php if ($pg['pages'] > 1): ?>
<nav class="pager" aria-label="Pagination">
  <span class="muted"><?= (int) $pg['total'] ?> results</span>
  <div class="pager-links">
    <?php if ($pg['page'] > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e(page_url($pg['page'] - 1)) ?>">← Prev</a><?php endif; ?>
    <span class="pager-now">Page <?= (int) $pg['page'] ?> of <?= (int) $pg['pages'] ?></span>
    <?php if ($pg['page'] < $pg['pages']): ?><a class="btn btn-ghost btn-sm" href="<?= e(page_url($pg['page'] + 1)) ?>">Next →</a><?php endif; ?>
  </div>
</nav>
<?php endif; ?>
