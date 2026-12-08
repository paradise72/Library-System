<?php
declare(strict_types=1);

// PHP's built-in dev server: let it serve existing static files (Apache does this via .htaccess)
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && basename($file) !== 'index.php') {
        return false;
    }
}

require __DIR__ . '/../src/bootstrap.php';
foreach (glob(__DIR__ . '/../src/controllers/*.php') as $f) {
    require $f;
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (getenv('APP_DEBUG') === '1') {
        http_response_code(500);
        echo '<pre>' . e((string) $e) . '</pre>';
        return;
    }
    abort(500);
});

// Make sure tables exist (cheap check; real migration runs at container start)
try {
    if (!is_sqlite() || is_file(getenv('DB_PATH') ?: __DIR__ . '/../storage/library.sqlite')) {
        db()->query('SELECT 1 FROM users LIMIT 1');
    } else {
        migrate();
    }
} catch (Throwable $e) {
    migrate();
}

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$routes = require __DIR__ . '/../src/routes.php';
$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

foreach ($routes as [$m, $pattern, $handler, $roles]) {
    if ($m !== $method) {
        continue;
    }
    $regex = '#^' . preg_replace('#\{id\}#', '(\d+)', $pattern) . '$#';
    if (!preg_match($regex, $path, $matches)) {
        continue;
    }
    array_shift($matches);

    if ($roles !== null) {
        $user = current_user();
        if (!$user) {
            redirect('/login');
        }
        if ($roles !== ['*'] && !in_array($user['role'], $roles, true)) {
            abort(403);
        }
    }
    if ($method === 'POST') {
        verify_csrf();
    }
    $handler(...array_map('intval', $matches));
    if ($method === 'GET') {
        forget_input();
    }
    exit;
}

abort(404);
