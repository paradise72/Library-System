<h2>Create your account</h2>
<p class="muted mb">Join as a client to start borrowing books.</p>
<form method="post" action="/register" class="form">
  <?= csrf_field() ?>
  <label class="field"><span>Full name</span>
    <input type="text" name="name" value="<?= e(old('name')) ?>" required autofocus autocomplete="name">
  </label>
  <label class="field"><span>Email</span>
    <input type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email">
  </label>
  <label class="field"><span>Phone <em>(optional)</em></span>
    <input type="tel" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel">
  </label>
  <div class="grid-2">
    <label class="field"><span>Password</span>
      <input type="password" name="password" minlength="8" required autocomplete="new-password">
    </label>
    <label class="field"><span>Confirm</span>
      <input type="password" name="password_confirm" minlength="8" required autocomplete="new-password">
    </label>
  </div>
  <small class="muted">At least 8 characters.</small>
  <button class="btn btn-primary btn-block" type="submit">Create account</button>
</form>
<p class="muted center mt">Already registered? <a href="/login">Sign in</a></p>
