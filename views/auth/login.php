<h2>Welcome back</h2>
<p class="muted mb">Sign in to your library account.</p>
<form method="post" action="/login" class="form" autocomplete="on">
  <?= csrf_field() ?>
  <label class="field"><span>Email</span>
    <input type="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="username" placeholder="you@example.com">
  </label>
  <label class="field"><span>Password</span>
    <div class="pw">
      <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
      <button type="button" class="pw-toggle" data-pw aria-label="Show password"><?= icon('eye', 18) ?></button>
    </div>
  </label>
  <button class="btn btn-primary btn-block" type="submit">Sign in</button>
</form>
<p class="muted center mt">New here? <a href="/register">Create a client account</a></p>
<?php if (getenv('SEED_DEMO') === '1'): ?>
  <details class="demo">
    <summary>Demo accounts</summary>
    <table class="mini">
      <tr><td>Admin</td><td>admin@library.test</td></tr>
      <tr><td>Librarian</td><td>librarian@library.test</td></tr>
      <tr><td>Client</td><td>client@library.test</td></tr>
    </table>
    <small class="muted">Librarian &amp; client password: <code>Password@123</code></small>
  </details>
<?php endif; ?>
