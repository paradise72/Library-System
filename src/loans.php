<?php
declare(strict_types=1);

/** Lending rules and transactional operations. */

function lend_book(int $bookId, int $userId, ?int $issuedBy): array
{
    $pdo = db();
    $user = row('SELECT id, role, active FROM users WHERE id = ?', [$userId]);
    if (!$user || $user['role'] !== 'client' || !(int) $user['active']) {
        return [false, 'That client account is not available.'];
    }
    $book = row('SELECT id, title, is_active FROM books WHERE id = ?', [$bookId]);
    if (!$book || !(int) $book['is_active']) {
        return [false, 'This book is not available for lending.'];
    }
    $active = (int) val('SELECT COUNT(*) FROM loans WHERE user_id = ? AND returned_at IS NULL', [$userId]);
    $max = (int) setting('max_loans', 3);
    if ($active >= $max) {
        return [false, "Loan limit reached ($max books at a time)."];
    }
    if ((int) val('SELECT COUNT(*) FROM loans WHERE user_id = ? AND returned_at IS NULL AND due_at < ?', [$userId, now()]) > 0) {
        return [false, 'Overdue books must be returned before borrowing again.'];
    }
    if ((int) val('SELECT COUNT(*) FROM loans WHERE user_id = ? AND book_id = ? AND returned_at IS NULL', [$userId, $bookId]) > 0) {
        return [false, 'This client already has a copy of this book.'];
    }

    $pdo->beginTransaction();
    try {
        // Atomic decrement: only succeeds while a copy remains.
        $st = q('UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0 AND is_active = 1', [$bookId]);
        if ($st->rowCount() !== 1) {
            $pdo->rollBack();
            return [false, 'No copies are currently available.'];
        }
        $days = (int) setting('loan_days', 14);
        $id = insert('loans', [
            'book_id'   => $bookId,
            'user_id'   => $userId,
            'issued_by' => $issuedBy,
            'issued_at' => now(),
            'due_at'    => date('Y-m-d 23:59:59', strtotime("+$days days")),
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    log_activity('loan.issue', "Loan #$id: \"{$book['title']}\" to user #$userId");
    return [true, "“{$book['title']}” was issued. Due " . fmt_date(date('Y-m-d', strtotime("+$days days"))) . '.'];
}

function overdue_days(array $loan): int
{
    $end = $loan['returned_at'] ?: now();
    $diff = strtotime($end) - strtotime($loan['due_at']);
    return $diff > 0 ? (int) ceil($diff / 86400) : 0;
}

function fine_for(array $loan): float
{
    return round(overdue_days($loan) * (float) setting('fine_per_day', '0.50'), 2);
}

function return_loan(int $loanId, ?int $actorId): array
{
    $pdo = db();
    $loan = row('SELECT l.*, b.title FROM loans l JOIN books b ON b.id = l.book_id WHERE l.id = ?', [$loanId]);
    if (!$loan) {
        return [false, 'Loan not found.'];
    }
    if ($loan['returned_at'] !== null) {
        return [false, 'This book was already returned.'];
    }
    $fine = fine_for($loan);
    $pdo->beginTransaction();
    try {
        $st = q('UPDATE loans SET returned_at = ?, returned_to = ?, fine_amount = ? WHERE id = ? AND returned_at IS NULL',
            [now(), $actorId, $fine, $loanId]);
        if ($st->rowCount() !== 1) {
            $pdo->rollBack();
            return [false, 'This book was already returned.'];
        }
        q('UPDATE books SET available_copies = available_copies + 1 WHERE id = ?', [$loan['book_id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    log_activity('loan.return', "Loan #$loanId returned" . ($fine > 0 ? ' with fine ' . money($fine) : ''));
    $msg = "“{$loan['title']}” returned.";
    if ($fine > 0) {
        $msg .= ' Late fine: ' . money($fine) . '.';
    }
    return [true, $msg];
}

/** Display state of a loan row: returned | overdue | active */
function loan_state(array $l): string
{
    if ($l['returned_at'] !== null) {
        return 'returned';
    }
    return strtotime($l['due_at']) < time() ? 'overdue' : 'active';
}
