<?php
declare(strict_types=1);

function home(): void
{
    redirect(home_for(current_user()['role']));
}

function login_form(): void
{
    if (current_user()) {
        home();
    }
    view('auth/login', ['title' => 'Sign in'], 'auth');
}

function login_submit(): void
{
    $email = strtolower(input('email'));
    $pass = (string) ($_POST['password'] ?? '');
    if ($wait = login_locked($email)) {
        flash('error', "Too many attempts. Try again in {$wait}s.");
        remember_input();
        redirect('/login');
    }
    $u = row('SELECT id, password_hash, active FROM users WHERE email = ?', [$email]);
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        login_failed($email);
        flash('error', 'Incorrect email or password.');
        remember_input();
        redirect('/login');
    }
    if (!(int) $u['active']) {
        flash('error', 'This account is deactivated. Please contact the library.');
        redirect('/login');
    }
    login_user((int) $u['id']);
    forget_input();
    log_activity('auth.login');
    home();
}

function register_form(): void
{
    if (current_user()) {
        home();
    }
    view('auth/register', ['title' => 'Create account'], 'auth');
}

function register_submit(): void
{
    $name = input('name');
    $email = strtolower(input('email'));
    $phone = input('phone');
    $pass = (string) ($_POST['password'] ?? '');
    $errors = [];
    if (mb_strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== (string) ($_POST['password_confirm'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!$errors && val('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
        $errors[] = 'An account with this email already exists.';
    }
    if ($errors) {
        foreach ($errors as $e) flash('error', $e);
        remember_input();
        redirect('/register');
    }
    $id = insert('users', [
        'name' => $name, 'email' => $email, 'phone' => $phone ?: null,
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        'role' => 'client', 'active' => 1, 'created_at' => now(),
    ]);
    login_user($id);
    forget_input();
    flash('success', 'Welcome! Your account is ready — find something to read.');
    home();
}

function logout_submit(): void
{
    logout_user();
    flash('success', 'You have been signed out.');
    redirect('/login');
}

function profile_form(): void
{
    view('auth/profile', ['title' => 'My profile', 'nav' => 'profile']);
}

function profile_submit(): void
{
    $u = current_user();
    $name = input('name');
    $phone = input('phone');
    if (mb_strlen($name) < 2) {
        flash('error', 'Please enter your name.');
        redirect('/profile');
    }
    $data = ['name' => $name, 'phone' => $phone ?: null];
    $new = (string) ($_POST['password'] ?? '');
    if ($new !== '') {
        $hash = val('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) {
            flash('error', 'Current password is incorrect.');
            redirect('/profile');
        }
        if (strlen($new) < 8 || $new !== (string) ($_POST['password_confirm'] ?? '')) {
            flash('error', 'New password must be 8+ characters and match the confirmation.');
            redirect('/profile');
        }
        $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
    }
    update('users', (int) $u['id'], $data);
    flash('success', 'Profile updated.');
    redirect('/profile');
}
