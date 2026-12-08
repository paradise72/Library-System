<?php
declare(strict_types=1);

const ROLES = ['admin', 'librarian', 'client'];

function users_index(): void
{
    $w = [];
    $p = [];
    if (($s = input('q')) !== '') {
        $w[] = '(name LIKE ? OR email LIKE ?)';
        array_push($p, "%$s%", "%$s%");
    }
    if (in_array($r = input('role'), ROLES, true)) {
        $w[] = 'role = ?';
        $p[] = $r;
    }
    $where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
    $total = (int) val("SELECT COUNT(*) FROM users $where", $p);
    $pg = paginate($total, 15);
    $users = rows("SELECT id, name, email, role, phone, active, created_at FROM users $where
                   ORDER BY role, name LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    view('admin/users', ['title' => 'Users', 'nav' => 'users', 'users' => $users, 'pg' => $pg]);
}

function user_new(): void
{
    view('admin/user_form', ['title' => 'Add user', 'nav' => 'users', 'u' => ['id' => 0, 'name' => '', 'email' => '', 'phone' => '', 'role' => 'librarian', 'active' => 1]]);
}

function user_edit(int $id): void
{
    $u = row('SELECT id, name, email, phone, role, active FROM users WHERE id = ?', [$id]) ?? abort(404);
    view('admin/user_form', ['title' => 'Edit user', 'nav' => 'users', 'u' => $u]);
}

function user_store(): void
{
    $name = input('name');
    $email = strtolower(input('email'));
    $role = input('role');
    $pass = (string) ($_POST['password'] ?? '');
    $err = [];
    if (mb_strlen($name) < 2) $err[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.';
    if (!in_array($role, ROLES, true)) $err[] = 'Choose a role.';
    if (strlen($pass) < 8) $err[] = 'Password must be at least 8 characters.';
    if (!$err && val('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) $err[] = 'Email already in use.';
    if ($err) {
        foreach ($err as $e) flash('error', $e);
        remember_input();
        redirect('/admin/users/new');
    }
    $id = insert('users', [
        'name' => $name, 'email' => $email, 'phone' => input('phone') ?: null, 'role' => $role,
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'active' => 1, 'created_at' => now(),
    ]);
    log_activity('user.create', "$name ($role)");
    flash('success', "$name was added as " . role_label($role) . '.');
    redirect('/admin/users');
}

function user_update(int $id): void
{
    $u = row('SELECT id, role FROM users WHERE id = ?', [$id]) ?? abort(404);
    $me = (int) current_user()['id'];
    $name = input('name');
    $email = strtolower(input('email'));
    $role = input('role');
    $err = [];
    if (mb_strlen($name) < 2) $err[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.';
    if (!in_array($role, ROLES, true)) $err[] = 'Choose a role.';
    if (!$err && val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $id]) > 0) $err[] = 'Email already in use.';
    if ($id === $me && $role !== 'admin') $err[] = "You can't remove your own admin role.";
    if ($err) {
        foreach ($err as $e) flash('error', $e);
        remember_input();
        redirect("/admin/users/$id/edit");
    }
    $data = ['name' => $name, 'email' => $email, 'phone' => input('phone') ?: null, 'role' => $role];
    $pass = (string) ($_POST['password'] ?? '');
    if ($pass !== '') {
        if (strlen($pass) < 8) {
            flash('error', 'New password must be at least 8 characters.');
            redirect("/admin/users/$id/edit");
        }
        $data['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
    }
    update('users', $id, $data);
    log_activity('user.update', "$name ($role)");
    flash('success', 'User updated.');
    redirect('/admin/users');
}

function user_toggle(int $id): void
{
    $u = row('SELECT id, name, active FROM users WHERE id = ?', [$id]) ?? abort(404);
    if ($id === (int) current_user()['id']) {
        flash('error', "You can't deactivate your own account.");
        redirect('/admin/users');
    }
    $new = (int) $u['active'] ? 0 : 1;
    update('users', $id, ['active' => $new]);
    log_activity('user.status', ($new ? 'Activated ' : 'Deactivated ') . $u['name']);
    flash('success', $u['name'] . ($new ? ' was reactivated.' : ' was deactivated.'));
    redirect('/admin/users');
}

function settings_form(): void
{
    $s = [];
    foreach (default_settings() as $k => $v) {
        $s[$k] = setting($k, $v);
    }
    view('admin/settings', ['title' => 'Settings', 'nav' => 'settings', 's' => $s]);
}

function settings_submit(): void
{
    $name = input('library_name');
    $days = (int) input('loan_days');
    $max = (int) input('max_loans');
    $fine = input('fine_per_day');
    $cur = input('currency');
    if ($name === '' || $days < 1 || $days > 365 || $max < 1 || $max > 50 || !is_numeric($fine) || (float) $fine < 0 || $cur === '' || mb_strlen($cur) > 5) {
        flash('error', 'Please check the values: loan period 1–365 days, limit 1–50, fine ≥ 0.');
        redirect('/admin/settings');
    }
    save_setting('library_name', $name);
    save_setting('loan_days', (string) $days);
    save_setting('max_loans', (string) $max);
    save_setting('fine_per_day', number_format((float) $fine, 2, '.', ''));
    save_setting('currency', $cur);
    log_activity('settings.update', 'Lending rules updated');
    flash('success', 'Settings saved.');
    redirect('/admin/settings');
}

function activity_index(): void
{
    $total = (int) val('SELECT COUNT(*) FROM activity_log');
    $pg = paginate($total, 25);
    $log = rows("SELECT a.*, u.name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id
                 ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
    view('admin/activity', ['title' => 'Activity log', 'nav' => 'activity', 'log' => $log, 'pg' => $pg]);
}
