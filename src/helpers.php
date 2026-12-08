<?php
declare(strict_types=1);

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [403 => 'Access denied', 404 => 'Page not found', 419 => 'Session expired', 500 => 'Something went wrong'];
    $msgs = [
        403 => "You don't have permission to view this page.",
        404 => "We couldn't find what you were looking for.",
        419 => 'Your form session expired. Please go back and try again.',
        500 => 'An unexpected error occurred.',
    ];
    echo view('error', [
        'code' => $code,
        'title' => $titles[$code] ?? 'Error',
        'message' => $message ?: ($msgs[$code] ?? ''),
    ], current_user() ? 'app' : 'auth', true);
    exit;
}

// ---------- flash / old input ----------
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function old(string $key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

function remember_input(): void
{
    $_SESSION['old'] = $_POST;
    unset($_SESSION['old']['password'], $_SESSION['old']['password_confirm'], $_SESSION['old']['_csrf']);
}

function forget_input(): void
{
    unset($_SESSION['old']);
}

function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(419);
    }
}

// ---------- views ----------
function view(string $name, array $data = [], string $layout = 'app', bool $return = false): string
{
    $data['_user'] = current_user();
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $name . '.php';
    $content = ob_get_clean();
    ob_start();
    require __DIR__ . '/../views/layout_' . $layout . '.php';
    $html = ob_get_clean();
    if ($return) {
        return $html;
    }
    echo $html;
    return '';
}

// ---------- settings & activity ----------
function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (rows('SELECT k, v FROM settings') as $r) {
                $cache[$r['k']] = $r['v'];
            }
        } catch (Throwable $e) {
        }
    }
    return $cache[$key] ?? $default;
}

function save_setting(string $key, string $value): void
{
    if (val('SELECT COUNT(*) FROM settings WHERE k = ?', [$key]) > 0) {
        q('UPDATE settings SET v = ? WHERE k = ?', [$value, $key]);
    } else {
        q('INSERT INTO settings (k, v) VALUES (?, ?)', [$key, $value]);
    }
}

function log_activity(string $action, string $details = ''): void
{
    $u = current_user();
    q('INSERT INTO activity_log (user_id, action, details, created_at) VALUES (?, ?, ?, ?)',
        [$u['id'] ?? null, $action, mb_substr($details, 0, 255), now()]);
}

// ---------- formatting ----------
function money($n): string
{
    return e(setting('currency', '$')) . number_format((float) $n, 2);
}

function fmt_date(?string $s): string
{
    return $s ? date('d M Y', strtotime($s)) : '—';
}

function fmt_datetime(?string $s): string
{
    return $s ? date('d M Y, H:i', strtotime($s)) : '—';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $s .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $s ?: '?';
}

function cover_style(string $title): string
{
    $h = crc32($title) % 360;
    $h2 = ($h + 40) % 360;
    return "background: linear-gradient(135deg, hsl($h 65% 52%), hsl($h2 70% 38%));";
}

function badge(string $text, string $tone = 'neutral'): string
{
    return '<span class="badge badge-' . e($tone) . '">' . e($text) . '</span>';
}

function loan_badge(array $l): string
{
    return match (loan_state($l)) {
        'returned' => badge('Returned', 'success'),
        'overdue'  => badge('Overdue', 'danger'),
        default    => badge('On loan', 'info'),
    };
}

function book_availability(array $b): string
{
    if (!(int) $b['is_active']) {
        return badge('Withdrawn', 'neutral');
    }
    return (int) $b['available_copies'] > 0
        ? badge('Available', 'success')
        : badge('All copies out', 'warning');
}

// ---------- pagination ----------
function paginate(int $total, int $perPage = 12): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function page_url(int $page): string
{
    $q = $_GET;
    $q['page'] = $page;
    return strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($q);
}

// ---------- icons ----------
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
        'book'     => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/>',
        'library'  => '<path d="M4 4v16M9 4v16M14 6l4 14M20 5l-4 1"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'swap'     => '<path d="M4 8h14l-3-3M20 16H6l3 3"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alert'    => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'logout'   => '<path d="M9 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M16 8l4 4-4 4M20 12H9"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'tag'      => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1"/>',
        'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
        'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'     => '<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/>',
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'eye'      => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'coin'     => '<circle cx="12" cy="12" r="9"/><path d="M14.5 9a2.5 2 0 0 0-2.5-1.5c-1.4 0-2.5.7-2.5 1.9 0 2.7 5 1.2 5 3.9 0 1.2-1.1 1.9-2.5 1.9A2.5 2 0 0 1 9.5 15M12 6v1.5M12 16.5V18"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}
