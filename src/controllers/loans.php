<?php
declare(strict_types=1);

// ---------- client ----------
function borrow_submit(int $bookId): void
{
    [$ok, $msg] = lend_book($bookId, (int) current_user()['id'], null);
    flash($ok ? 'success' : 'error', $msg);
    redirect($ok ? '/my-loans' : "/books/$bookId");
}

function my_loans(): void
{
    $uid = (int) current_user()['id'];
    $loans = rows('SELECT l.*, b.title, b.author FROM loans l JOIN books b ON b.id = l.book_id
                   WHERE l.user_id = ? ORDER BY (l.returned_at IS NULL) DESC, l.issued_at DESC LIMIT 200', [$uid]);
    view('client/loans', ['title' => 'My loans', 'nav' => 'loans', 'loans' => $loans]);
}

// ---------- return (client own / staff any) ----------
function return_submit(int $id): void
{
    $loan = row('SELECT user_id FROM loans WHERE id = ?', [$id]) ?? abort(404);
    $u = current_user();
    if (!is_staff() && (int) $loan['user_id'] !== (int) $u['id']) {
        abort(403);
    }
    [$ok, $msg] = return_loan($id, (int) $u['id']);
    flash($ok ? 'success' : 'error', $msg);
    $back = $_POST['back'] ?? '';
    redirect(is_string($back) && str_starts_with($back, '/') && !str_starts_with($back, '//') ? $back : (is_staff() ? '/transactions' : '/my-loans'));
}

// ---------- staff ----------
function lend_form(): void
{
    $clients = rows("SELECT id, name, email FROM users WHERE role = 'client' AND active = 1 ORDER BY name");
    $books = rows('SELECT id, title, author, available_copies FROM books WHERE is_active = 1 AND available_copies > 0 ORDER BY title');
    view('loans/lend', [
        'title' => 'Lend a book', 'nav' => 'lend', 'clients' => $clients, 'books' => $books,
        'pre_book' => (int) input('book', '0'), 'pre_user' => (int) input('client', '0'),
    ]);
}

function lend_submit(): void
{
    $bookId = (int) input('book_id');
    $userId = (int) input('user_id');
    if (!$bookId || !$userId) {
        flash('error', 'Choose both a client and a book.');
        redirect('/lend');
    }
    [$ok, $msg] = lend_book($bookId, $userId, (int) current_user()['id']);
    flash($ok ? 'success' : 'error', $msg);
    redirect($ok ? '/transactions' : "/lend?book=$bookId&client=$userId");
}

function transactions_index(): void
{
    $where = [];
    $p = [];
    $status = input('status');
    $nowStr = now();
    if ($status === 'active') {
        $where[] = 'l.returned_at IS NULL AND l.due_at >= ?';
        $p[] = $nowStr;
    } elseif ($status === 'overdue') {
        $where[] = 'l.returned_at IS NULL AND l.due_at < ?';
        $p[] = $nowStr;
    } elseif ($status === 'returned') {
        $where[] = 'l.returned_at IS NOT NULL';
    } elseif ($status === 'fines') {
        $where[] = 'l.fine_amount > 0 AND l.fine_paid = 0';
    }
    if (($s = input('q')) !== '') {
        $where[] = '(b.title LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
        array_push($p, "%$s%", "%$s%", "%$s%");
    }
    if (($uid = (int) input('client', '0')) > 0) {
        $where[] = 'l.user_id = ?';
        $p[] = $uid;
    }
    $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $from = 'FROM loans l JOIN books b ON b.id = l.book_id JOIN users u ON u.id = l.user_id';
    $total = (int) val("SELECT COUNT(*) $from $w", $p);
    $pg = paginate($total, 15);
    $loans = rows("SELECT l.*, b.title, b.author, u.name AS client_name, u.email AS client_email
                   $from $w ORDER BY l.issued_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    view('loans/transactions', ['title' => 'Transactions', 'nav' => $status === 'overdue' ? 'overdue' : 'transactions', 'loans' => $loans, 'pg' => $pg]);
}

function fine_paid_submit(int $id): void
{
    q('UPDATE loans SET fine_paid = 1 WHERE id = ? AND fine_amount > 0', [$id]);
    log_activity('loan.fine_paid', "Loan #$id fine settled");
    flash('success', 'Fine marked as paid.');
    $back = $_POST['back'] ?? '';
    redirect(is_string($back) && str_starts_with($back, '/') && !str_starts_with($back, '//') ? $back : '/transactions');
}

function clients_index(): void
{
    $s = input('q');
    $p = [];
    $w = "WHERE u.role = 'client'";
    if ($s !== '') {
        $w .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
        $p = ["%$s%", "%$s%"];
    }
    $clients = rows("SELECT u.id, u.name, u.email, u.phone, u.active, u.created_at,
                        (SELECT COUNT(*) FROM loans l WHERE l.user_id = u.id AND l.returned_at IS NULL) AS on_loan,
                        (SELECT COUNT(*) FROM loans l WHERE l.user_id = u.id AND l.returned_at IS NULL AND l.due_at < ?) AS overdue
                     FROM users u $w ORDER BY u.name LIMIT 200", [now(), ...$p]);
    view('staff/clients', ['title' => 'Clients', 'nav' => 'clients', 'clients' => $clients]);
}
