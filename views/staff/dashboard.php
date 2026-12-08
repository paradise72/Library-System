<?php $s = $stats; $maxDay = max(1, ...array_values($week)); ?>
<div class="hero-banner">
  <div>
    <h1><?= $mode === 'admin' ? 'System overview' : 'Librarian desk' ?></h1>
    <p><?= $mode === 'admin' ? 'Coordinate users, lending rules and everything happening in the library.' : 'Manage books, lend and receive returns, and keep the shelves in order.' ?></p>
  </div>
  <div class="btn-row">
    <a href="/lend" class="btn btn-light"><?= icon('swap', 16) ?> Lend a book</a>
    <a href="/books/new" class="btn btn-outline-light"><?= icon('plus', 16) ?> Register book</a>
  </div>
</div>

<div class="stats">
  <div class="stat"><span class="stat-ico tone-info"><?= icon('book', 20) ?></span><div><strong><?= $s['books_titles'] ?></strong><span>Titles · <?= $s['copies'] ?> copies</span></div></div>
  <div class="stat"><span class="stat-ico tone-success"><?= icon('check', 20) ?></span><div><strong><?= $s['available'] ?></strong><span>Copies available</span></div></div>
  <div class="stat"><span class="stat-ico tone-violet"><?= icon('swap', 20) ?></span><div><strong><?= $s['on_loan'] ?></strong><span>Currently on loan</span></div></div>
  <div class="stat"><span class="stat-ico tone-danger"><?= icon('alert', 20) ?></span><div><strong><?= $s['overdue'] ?></strong><span>Overdue</span></div></div>
  <div class="stat"><span class="stat-ico tone-info"><?= icon('users', 20) ?></span><div><strong><?= $s['clients'] ?></strong><span>Active clients</span></div></div>
  <div class="stat"><span class="stat-ico tone-warning"><?= icon('coin', 20) ?></span><div><strong><?= money($s['fines_due']) ?></strong><span>Fines recorded (unpaid)</span></div></div>
</div>

<?php if ($mode === 'admin'): ?>
<div class="role-strip">
  <?php foreach (['admin' => 'Administrators', 'librarian' => 'Librarians', 'client' => 'Clients'] as $k => $l): ?>
    <a class="role-pill" href="/admin/users?role=<?= $k ?>"><strong><?= (int) $users[$k] ?></strong> <?= $l ?></a>
  <?php endforeach; ?>
  <a class="btn btn-primary btn-sm" href="/admin/users/new"><?= icon('plus', 14) ?> Add user</a>
</div>
<?php endif; ?>

<div class="two-col">
  <div class="card">
    <div class="card-head"><h3>Loans this week</h3><span class="muted">Last 7 days</span></div>
    <div class="bars" role="img" aria-label="Loans per day for the last 7 days">
      <?php foreach ($week as $d => $n): ?>
        <div class="bar-col"><span class="bar-val"><?= $n ?></span><div class="bar" style="height: <?= max(4, round($n / $maxDay * 100)) ?>%"></div><span class="bar-lbl"><?= date('D', strtotime($d)) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h3>Most borrowed</h3></div>
    <?php if (!$top): ?><p class="muted">No lending data yet.</p><?php else: ?>
    <ol class="rank">
      <?php foreach ($top as $t): ?>
        <li><a href="/books/<?= (int) $t['id'] ?>"><strong><?= e($t['title']) ?></strong><small><?= e($t['author']) ?></small></a><span class="chip"><?= (int) $t['n'] ?>×</span></li>
      <?php endforeach; ?>
    </ol><?php endif; ?>
  </div>
</div>

<div class="two-col">
  <div class="card flush">
    <div class="card-head pad"><h3>Overdue returns</h3><a href="/transactions?status=overdue">View all →</a></div>
    <?php if (!$due): ?><div class="empty sm"><p class="muted">Nothing is overdue. 🎉</p></div><?php else: ?>
    <div class="table-wrap"><table class="table compact"><tbody>
      <?php foreach ($due as $l): ?>
        <tr><td><strong><?= e($l['title']) ?></strong><small><?= e($l['client_name']) ?></small></td><td><span class="text-danger"><?= overdue_days($l) ?>d late</span></td>
        <td class="actions"><form method="post" action="/loans/<?= (int) $l['id'] ?>/return"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e(home_for($_user['role'])) ?>"><button class="btn btn-ghost btn-sm" type="submit">Return</button></form></td></tr>
      <?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>
  <div class="card flush">
    <div class="card-head pad"><h3>Recent transactions</h3><a href="/transactions">View all →</a></div>
    <?php if (!$recent): ?><div class="empty sm"><p class="muted">No transactions yet.</p></div><?php else: ?>
    <div class="table-wrap"><table class="table compact"><tbody>
      <?php foreach ($recent as $l): ?>
        <tr><td><strong><?= e($l['title']) ?></strong><small><?= e($l['client_name']) ?> · <?= fmt_date($l['issued_at']) ?></small></td><td><?= loan_badge($l) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>
</div>

<?php if ($mode === 'admin'): ?>
<div class="card flush">
  <div class="card-head pad"><h3>Latest activity</h3><a href="/admin/activity">Full log →</a></div>
  <div class="table-wrap"><table class="table compact"><tbody>
    <?php foreach ($activity as $a): ?>
      <tr><td><strong><?= e($a['name'] ?? 'System') ?></strong></td><td><code><?= e($a['action']) ?></code></td><td class="muted"><?= e($a['details']) ?></td><td class="muted nowrap"><?= fmt_datetime($a['created_at']) ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
