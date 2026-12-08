<?php
/** @var array $_user */
$role = $_user['role'];
$nav = $nav ?? '';
$libName = setting('library_name', 'Library');

$items = [];
if ($role === 'client') {
    $items = [
        ['dashboard', '/client', 'home', 'Dashboard'],
        ['catalog', '/catalog', 'search', 'Browse books'],
        ['loans', '/my-loans', 'swap', 'My loans'],
    ];
} else {
    $items[] = ['dashboard', home_for($role), 'home', 'Dashboard'];
    $items[] = ['books', '/books', 'book', 'Books'];
    $items[] = ['lend', '/lend', 'plus', 'Lend a book'];
    $items[] = ['transactions', '/transactions', 'swap', 'Transactions'];
    $items[] = ['overdue', '/transactions?status=overdue', 'alert', 'Overdue'];
    $items[] = ['categories', '/categories', 'tag', 'Categories'];
    $items[] = ['clients', '/clients', 'users', 'Clients'];
    if ($role === 'admin') {
        $items[] = ['--', '', '', 'Administration'];
        $items[] = ['users', '/admin/users', 'shield', 'Users & roles'];
        $items[] = ['settings', '/admin/settings', 'settings', 'Settings'];
        $items[] = ['activity', '/admin/activity', 'activity', 'Activity log'];
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Library') ?> · <?= e($libName) ?></title>
<script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(home_for($role)) ?>">
      <span class="brand-mark"><?= icon('library', 22) ?></span>
      <span class="brand-name"><?= e($libName) ?></span>
    </a>
    <nav class="nav" aria-label="Main">
      <?php foreach ($items as [$key, $href, $ico, $label]): ?>
        <?php if ($key === '--'): ?>
          <div class="nav-section"><?= e($label) ?></div>
        <?php else: ?>
          <a href="<?= e($href) ?>" class="nav-link<?= $nav === $key ? ' active' : '' ?>"><?= icon($ico, 18) ?><span><?= e($label) ?></span></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a href="/profile" class="me<?= $nav === 'profile' ? ' active' : '' ?>">
        <span class="avatar"><?= e(initials($_user['name'])) ?></span>
        <span class="me-text"><strong><?= e($_user['name']) ?></strong><small><?= e(role_label($role)) ?></small></span>
      </a>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" id="menuBtn" aria-label="Open menu"><?= icon('menu') ?></button>
      <div class="topbar-title"><?= e($title ?? '') ?></div>
      <div class="topbar-actions">
        <button class="icon-btn" id="themeBtn" aria-label="Toggle dark mode" title="Toggle theme"><span class="show-light"><?= icon('moon') ?></span><span class="show-dark"><?= icon('sun') ?></span></button>
        <form method="post" action="/logout" class="inline">
          <?= csrf_field() ?>
          <button class="btn btn-ghost btn-sm" type="submit"><?= icon('logout', 16) ?> <span class="hide-sm">Sign out</span></button>
        </form>
      </div>
    </header>

    <main class="content">
      <?php foreach (flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= icon($f['type'] === 'success' ? 'check' : 'alert', 18) ?><span><?= e($f['msg']) ?></span></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="/assets/app.js" defer></script>
</body>
</html>
