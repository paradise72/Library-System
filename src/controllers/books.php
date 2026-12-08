<?php
declare(strict_types=1);

function categories_all(): array
{
    return rows('SELECT id, name FROM categories ORDER BY name');
}

/** Builds WHERE for catalogue/books filters. */
function book_filters(bool $staff): array
{
    $where = [];
    $p = [];
    if (!$staff) {
        $where[] = 'b.is_active = 1';
    }
    if (($s = input('q', '')) !== '') {
        $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
        array_push($p, "%$s%", "%$s%", "%$s%");
    }
    if (($c = (int) input('category', '0')) > 0) {
        $where[] = 'b.category_id = ?';
        $p[] = $c;
    }
    $a = input('availability');
    if ($a === 'available') {
        $where[] = 'b.available_copies > 0 AND b.is_active = 1';
    } elseif ($a === 'out') {
        $where[] = 'b.available_copies = 0 AND b.is_active = 1';
    } elseif ($a === 'withdrawn' && $staff) {
        $where[] = 'b.is_active = 0';
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $p];
}

function catalog_index(): void
{
    [$w, $p] = book_filters(false);
    $total = (int) val("SELECT COUNT(*) FROM books b $w", $p);
    $pg = paginate($total, 12);
    $books = rows("SELECT b.*, c.name AS category FROM books b LEFT JOIN categories c ON c.id = b.category_id
                   $w ORDER BY b.title LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    $mine = [];
    if (current_user()['role'] === 'client') {
        $mine = array_column(rows('SELECT book_id FROM loans WHERE user_id = ? AND returned_at IS NULL', [current_user()['id']]), 'book_id');
    }
    view('books/catalog', [
        'title' => 'Browse catalogue', 'nav' => 'catalog',
        'books' => $books, 'pg' => $pg, 'cats' => categories_all(), 'mine' => $mine,
    ]);
}

function books_index(): void
{
    [$w, $p] = book_filters(true);
    $total = (int) val("SELECT COUNT(*) FROM books b $w", $p);
    $pg = paginate($total, 15);
    $books = rows("SELECT b.*, c.name AS category FROM books b LEFT JOIN categories c ON c.id = b.category_id
                   $w ORDER BY b.title LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    view('books/index', [
        'title' => 'Books', 'nav' => 'books', 'books' => $books, 'pg' => $pg, 'cats' => categories_all(),
    ]);
}

function book_show(int $id): void
{
    $book = row('SELECT b.*, c.name AS category FROM books b LEFT JOIN categories c ON c.id = b.category_id WHERE b.id = ?', [$id]);
    if (!$book || (!(int) $book['is_active'] && !is_staff())) {
        abort(404);
    }
    $history = [];
    $holders = [];
    if (is_staff()) {
        $history = rows('SELECT l.*, u.name AS client_name, u.email AS client_email FROM loans l JOIN users u ON u.id = l.user_id
                         WHERE l.book_id = ? ORDER BY l.issued_at DESC LIMIT 50', [$id]);
    }
    $hasIt = false;
    if (current_user()['role'] === 'client') {
        $hasIt = (int) val('SELECT COUNT(*) FROM loans WHERE user_id = ? AND book_id = ? AND returned_at IS NULL', [current_user()['id'], $id]) > 0;
    }
    view('books/show', [
        'title' => $book['title'], 'nav' => is_staff() ? 'books' : 'catalog',
        'book' => $book, 'history' => $history, 'hasIt' => $hasIt,
    ]);
}

function book_blank(): array
{
    return ['id' => 0, 'isbn' => '', 'title' => '', 'author' => '', 'publisher' => '', 'year' => '', 'category_id' => '',
            'shelf' => '', 'description' => '', 'total_copies' => 1, 'available_copies' => 1, 'is_active' => 1];
}

function book_new(): void
{
    view('books/form', ['title' => 'Register a book', 'nav' => 'books', 'book' => book_blank(), 'cats' => categories_all()]);
}

function book_edit(int $id): void
{
    $book = row('SELECT * FROM books WHERE id = ?', [$id]) ?? abort(404);
    view('books/form', ['title' => 'Edit book', 'nav' => 'books', 'book' => $book, 'cats' => categories_all()]);
}

function book_validate(int $id = 0): array
{
    $d = [
        'isbn' => input('isbn') ?: null,
        'title' => input('title'),
        'author' => input('author'),
        'publisher' => input('publisher') ?: null,
        'year' => input('year') !== '' ? (int) input('year') : null,
        'category_id' => (int) input('category_id') ?: null,
        'shelf' => input('shelf') ?: null,
        'description' => input('description') ?: null,
        'total_copies' => (int) input('total_copies', '1'),
    ];
    $err = [];
    if ($d['title'] === '') $err[] = 'Title is required.';
    if ($d['author'] === '') $err[] = 'Author is required.';
    if ($d['total_copies'] < 1 || $d['total_copies'] > 999) $err[] = 'Copies must be between 1 and 999.';
    if ($d['year'] !== null && ($d['year'] < 1000 || $d['year'] > (int) date('Y') + 1)) $err[] = 'Enter a valid publication year.';
    if ($d['isbn'] !== null) {
        $dup = val('SELECT COUNT(*) FROM books WHERE isbn = ? AND id <> ?', [$d['isbn'], $id]);
        if ($dup > 0) $err[] = 'A book with this ISBN is already registered.';
    }
    return [$d, $err];
}

function book_store(): void
{
    [$d, $err] = book_validate();
    if ($err) {
        foreach ($err as $e) flash('error', $e);
        remember_input();
        redirect('/books/new');
    }
    $d['available_copies'] = $d['total_copies'];
    $d['is_active'] = 1;
    $d['created_at'] = now();
    $id = insert('books', $d);
    log_activity('book.create', "Registered \"{$d['title']}\" ({$d['total_copies']} copies)");
    flash('success', 'Book registered.');
    redirect("/books/$id");
}

function book_update(int $id): void
{
    $book = row('SELECT * FROM books WHERE id = ?', [$id]) ?? abort(404);
    [$d, $err] = book_validate($id);
    $out = (int) val('SELECT COUNT(*) FROM loans WHERE book_id = ? AND returned_at IS NULL', [$id]);
    if ($d['total_copies'] < $out) {
        $err[] = "$out copies are currently on loan, so total copies can't be lower than that.";
    }
    if ($err) {
        foreach ($err as $e) flash('error', $e);
        remember_input();
        redirect("/books/$id/edit");
    }
    $d['available_copies'] = $d['total_copies'] - $out;
    update('books', $id, $d);
    log_activity('book.update', "Updated \"{$d['title']}\"");
    flash('success', 'Book updated.');
    redirect("/books/$id");
}

function book_toggle(int $id): void
{
    $book = row('SELECT id, title, is_active FROM books WHERE id = ?', [$id]) ?? abort(404);
    $new = (int) $book['is_active'] ? 0 : 1;
    update('books', $id, ['is_active' => $new]);
    log_activity('book.availability', ($new ? 'Restored' : 'Withdrew') . " \"{$book['title']}\"");
    flash('success', $new ? 'Book is back in circulation.' : 'Book withdrawn from circulation.');
    redirect("/books/$id");
}

function book_delete(int $id): void
{
    $book = row('SELECT id, title FROM books WHERE id = ?', [$id]) ?? abort(404);
    if ((int) val('SELECT COUNT(*) FROM loans WHERE book_id = ?', [$id]) > 0) {
        flash('error', 'This book has loan history and can’t be deleted. Withdraw it from circulation instead.');
        redirect("/books/$id");
    }
    q('DELETE FROM books WHERE id = ?', [$id]);
    log_activity('book.delete', "Deleted \"{$book['title']}\"");
    flash('success', 'Book deleted.');
    redirect('/books');
}

// ---------- categories ----------
function categories_index(): void
{
    $cats = rows('SELECT c.id, c.name, COUNT(b.id) AS n FROM categories c LEFT JOIN books b ON b.category_id = c.id GROUP BY c.id, c.name ORDER BY c.name');
    view('books/categories', ['title' => 'Categories', 'nav' => 'categories', 'cats' => $cats]);
}

function category_store(): void
{
    $name = input('name');
    if ($name === '' || mb_strlen($name) > 120) {
        flash('error', 'Enter a category name.');
    } elseif (val('SELECT COUNT(*) FROM categories WHERE name = ?', [$name]) > 0) {
        flash('error', 'That category already exists.');
    } else {
        insert('categories', ['name' => $name]);
        log_activity('category.create', $name);
        flash('success', 'Category added.');
    }
    redirect('/categories');
}

function category_delete(int $id): void
{
    q('DELETE FROM categories WHERE id = ?', [$id]);
    log_activity('category.delete', "Category #$id");
    flash('success', 'Category removed. Its books are now uncategorised.');
    redirect('/categories');
}
