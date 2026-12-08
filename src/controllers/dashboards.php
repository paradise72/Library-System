<?php
declare(strict_types=1);

function stats_common(): array
{
    $now = now();
    return [
        'books_titles' => (int) val('SELECT COUNT(*) FROM books'),
        'copies'       => (int) val('SELECT COALESCE(SUM(total_copies),0) FROM books'),
        'available'    => (int) val('SELECT COALESCE(SUM(available_copies),0) FROM books WHERE is_active = 1'),
        'on_loan'      => (int) val('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL'),
        'overdue'      => (int) val('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL AND due_at < ?', [$now]),
        'clients'      => (int) val("SELECT COUNT(*) FROM users WHERE role = 'client' AND active = 1"),
        'fines_due'    => (float) val('SELECT COALESCE(SUM(fine_amount),0) FROM loans WHERE fine_paid = 0'),
    ];
}

/** Loans issued per day for the last 7 days. */
function loans_last_week(): array
{
    $out = [];
    for ($i = 6; $i >= 0; $i--) {
        $out[date('Y-m-d', strtotime("-$i days"))] = 0;
    }
    $start = array_key_first($out) . ' 00:00:00';
    foreach (rows('SELECT SUBSTR(issued_at,1,10) AS d, COUNT(*) AS c FROM loans WHERE issued_at >= ? GROUP BY SUBSTR(issued_at,1,10)', [$start]) as $r) {
        if (isset($out[$r['d']])) {
            $out[$r['d']] = (int) $r['c'];
        }
    }
    return $out;
}

function dashboard_data(): array
{
    return [
        'stats'  => stats_common(),
        'week'   => loans_last_week(),
        'top'    => rows('SELECT b.id, b.title, b.author, COUNT(l.id) AS n FROM loans l JOIN books b ON b.id = l.book_id
                          GROUP BY b.id, b.title, b.author ORDER BY n DESC, b.title LIMIT 5'),
        'recent' => rows('SELECT l.*, b.title, u.name AS client_name FROM loans l JOIN books b ON b.id = l.book_id
                          JOIN users u ON u.id = l.user_id ORDER BY l.issued_at DESC LIMIT 6'),
        'due'    => rows('SELECT l.*, b.title, u.name AS client_name FROM loans l JOIN books b ON b.id = l.book_id
                          JOIN users u ON u.id = l.user_id WHERE l.returned_at IS NULL AND l.due_at < ? ORDER BY l.due_at LIMIT 6', [now()]),
    ];
}

function dashboard_librarian(): void
{
    view('staff/dashboard', ['title' => 'Librarian desk', 'nav' => 'dashboard', 'mode' => 'librarian'] + dashboard_data());
}

function dashboard_admin(): void
{
    $d = dashboard_data();
    $d['users'] = [
        'admin'     => (int) val("SELECT COUNT(*) FROM users WHERE role = 'admin'"),
        'librarian' => (int) val("SELECT COUNT(*) FROM users WHERE role = 'librarian'"),
        'client'    => (int) val("SELECT COUNT(*) FROM users WHERE role = 'client'"),
    ];
    $d['activity'] = rows('SELECT a.*, u.name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 6');
    view('staff/dashboard', ['title' => 'Administration', 'nav' => 'dashboard', 'mode' => 'admin'] + $d);
}

function dashboard_client(): void
{
    $uid = (int) current_user()['id'];
    $active = rows('SELECT l.*, b.title, b.author FROM loans l JOIN books b ON b.id = l.book_id
                    WHERE l.user_id = ? AND l.returned_at IS NULL ORDER BY l.due_at', [$uid]);
    $fines = (float) val('SELECT COALESCE(SUM(fine_amount),0) FROM loans WHERE user_id = ? AND fine_paid = 0', [$uid]);
    $total = (int) val('SELECT COUNT(*) FROM loans WHERE user_id = ?', [$uid]);
    $fresh = rows('SELECT b.*, c.name AS category FROM books b LEFT JOIN categories c ON c.id = b.category_id
                   WHERE b.is_active = 1 ORDER BY b.created_at DESC, b.id DESC LIMIT 4');
    view('client/dashboard', [
        'title' => 'My library', 'nav' => 'dashboard',
        'active' => $active, 'fines' => $fines, 'total' => $total, 'fresh' => $fresh,
    ]);
}
