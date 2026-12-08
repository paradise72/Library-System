<?php
declare(strict_types=1);

const STAFF = ['librarian', 'admin'];

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = $_SESSION['uid'] ?? null;
    $user = null;
    if ($id) {
        $u = row('SELECT id, name, email, role, phone, active FROM users WHERE id = ?', [$id]);
        if ($u && (int) $u['active'] === 1) {
            $user = $u;
        } else {
            unset($_SESSION['uid']);
        }
    }
    return $user;
}

function is_staff(): bool
{
    $u = current_user();
    return $u !== null && in_array($u['role'], STAFF, true);
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function home_for(string $role): string
{
    return match ($role) {
        'admin'     => '/admin',
        'librarian' => '/librarian',
        default     => '/client',
    };
}

function role_label(string $role): string
{
    return ['admin' => 'Administrator', 'librarian' => 'Librarian', 'client' => 'Client'][$role] ?? $role;
}

/** Simple brute-force throttle: 5 failures -> 60s lock (per session + per email). */
function login_locked(string $email): int
{
    $k = 'fail_' . sha1(strtolower($email));
    $f = $_SESSION[$k] ?? ['n' => 0, 't' => 0];
    if ($f['n'] >= 5 && time() - $f['t'] < 60) {
        return 60 - (time() - $f['t']);
    }
    return 0;
}

function login_failed(string $email): void
{
    $k = 'fail_' . sha1(strtolower($email));
    $f = $_SESSION[$k] ?? ['n' => 0, 't' => 0];
    if (time() - $f['t'] >= 60) {
        $f['n'] = 0;
    }
    $f['n']++;
    $f['t'] = time();
    $_SESSION[$k] = $f;
}
