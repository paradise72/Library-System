<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Library') ?> · <?= e(setting('library_name', 'Library')) ?></title>
<script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
<link rel="stylesheet" href="/assets/app.css">
</head>
<body class="auth-body">
<div class="auth-wrap">
  <section class="auth-hero">
    <div class="auth-hero-inner">
      <span class="brand-mark lg"><?= icon('library', 28) ?></span>
      <h1><?= e(setting('library_name', 'Library')) ?></h1>
      <p>Discover, borrow and return books — all in one calm, simple place.</p>
      <ul class="hero-points">
        <li><?= icon('search', 18) ?> Search the whole catalogue instantly</li>
        <li><?= icon('swap', 18) ?> Borrow and return in a click</li>
        <li><?= icon('clock', 18) ?> Track due dates and fines</li>
      </ul>
    </div>
  </section>
  <section class="auth-panel">
    <div class="auth-card">
      <?php foreach (flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= icon($f['type'] === 'success' ? 'check' : 'alert', 18) ?><span><?= e($f['msg']) ?></span></div>
      <?php endforeach; ?>
      <?= $content ?>
    </div>
  </section>
</div>
<script src="/assets/app.js" defer></script>
</body>
</html>
