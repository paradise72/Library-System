<div class="page-head"><div><h1>Settings</h1><p class="muted">Lending rules apply to every new loan across the library.</p></div></div>
<div class="card narrow">
  <form method="post" action="/admin/settings" class="form">
    <?= csrf_field() ?>
    <label class="field"><span>Library name</span><input type="text" name="library_name" value="<?= e($s['library_name']) ?>" required maxlength="80"></label>
    <div class="grid-2">
      <label class="field"><span>Loan period (days)</span><input type="number" name="loan_days" value="<?= e($s['loan_days']) ?>" min="1" max="365" required></label>
      <label class="field"><span>Max books per client</span><input type="number" name="max_loans" value="<?= e($s['max_loans']) ?>" min="1" max="50" required></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>Late fine per day</span><input type="number" step="0.01" min="0" name="fine_per_day" value="<?= e($s['fine_per_day']) ?>" required></label>
      <label class="field"><span>Currency symbol</span><input type="text" name="currency" value="<?= e($s['currency']) ?>" maxlength="5" required></label>
    </div>
    <div><button class="btn btn-primary" type="submit">Save settings</button></div>
  </form>
</div>
