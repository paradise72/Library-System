<?php
declare(strict_types=1);

/**
 * Creates tables (idempotent) and seeds the first admin account.
 * Works on MySQL (Docker) and SQLite (local dev/testing).
 */
function migrate(): void
{
    $sqlite = is_sqlite();
    $pk     = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $int    = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
    $tail   = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo    = db();

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $pk,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT 'client',
        phone VARCHAR(40) NULL,
        active TINYINT NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id $pk,
        name VARCHAR(120) NOT NULL UNIQUE
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS books (
        id $pk,
        isbn VARCHAR(30) NULL,
        title VARCHAR(255) NOT NULL,
        author VARCHAR(255) NOT NULL,
        publisher VARCHAR(190) NULL,
        year SMALLINT NULL,
        category_id $int NULL,
        shelf VARCHAR(40) NULL,
        description TEXT NULL,
        total_copies INT NOT NULL DEFAULT 1,
        available_copies INT NOT NULL DEFAULT 1,
        is_active TINYINT NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS loans (
        id $pk,
        book_id $int NOT NULL,
        user_id $int NOT NULL,
        issued_by $int NULL,
        issued_at DATETIME NOT NULL,
        due_at DATETIME NOT NULL,
        returned_at DATETIME NULL,
        returned_to $int NULL,
        fine_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        fine_paid TINYINT NOT NULL DEFAULT 0,
        FOREIGN KEY (book_id) REFERENCES books(id),
        FOREIGN KEY (user_id) REFERENCES users(id)
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        k VARCHAR(64) NOT NULL PRIMARY KEY,
        v VARCHAR(255) NOT NULL
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id $pk,
        user_id $int NULL,
        action VARCHAR(60) NOT NULL,
        details VARCHAR(255) NULL,
        created_at DATETIME NOT NULL
    )$tail");

    // Defaults
    foreach (default_settings() as $k => $v) {
        if (val('SELECT COUNT(*) FROM settings WHERE k = ?', [$k]) == 0) {
            q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, (string) $v]);
        }
    }

    // First admin
    if ((int) val('SELECT COUNT(*) FROM users') === 0) {
        $email = getenv('ADMIN_EMAIL') ?: 'admin@library.test';
        $pass  = getenv('ADMIN_PASSWORD') ?: 'Admin@12345';
        insert('users', [
            'name' => 'System Admin', 'email' => $email,
            'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
            'role' => 'admin', 'active' => 1, 'created_at' => now(),
        ]);
        if (getenv('SEED_DEMO') === '1') {
            seed_demo();
        }
    }
}

function default_settings(): array
{
    return [
        'library_name'    => 'Athenaeum Library',
        'loan_days'       => 14,
        'max_loans'       => 3,
        'fine_per_day'    => '0.50',
        'currency'        => '$',
    ];
}

function seed_demo(): void
{
    $mk = fn($name, $email, $role) => insert('users', [
        'name' => $name, 'email' => $email,
        'password_hash' => password_hash('Password@123', PASSWORD_DEFAULT),
        'role' => $role, 'active' => 1, 'created_at' => now(),
    ]);
    $mk('Lena Librarian', 'librarian@library.test', 'librarian');
    $mk('Carl Client', 'client@library.test', 'client');
    $mk('Amara Okafor', 'amara@library.test', 'client');

    $cats = [];
    foreach (['Fiction', 'Science', 'Technology', 'History', 'Business', 'Children'] as $c) {
        $cats[$c] = insert('categories', ['name' => $c]);
    }
    $books = [
        ['9780141439518', 'Pride and Prejudice', 'Jane Austen', 'Penguin', 1813, 'Fiction', 'A1-02', 4],
        ['9780743273565', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Scribner', 1925, 'Fiction', 'A1-05', 3],
        ['9780553380163', 'A Brief History of Time', 'Stephen Hawking', 'Bantam', 1988, 'Science', 'B2-01', 2],
        ['9780062316097', 'Sapiens', 'Yuval Noah Harari', 'Harper', 2015, 'History', 'C3-04', 3],
        ['9780132350884', 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'Technology', 'D1-01', 2],
        ['9780135957059', 'The Pragmatic Programmer', 'Andrew Hunt, David Thomas', 'Addison-Wesley', 2019, 'Technology', 'D1-02', 2],
        ['9780743269513', 'The Lean Startup', 'Eric Ries', 'Crown', 2011, 'Business', 'E4-03', 3],
        ['9780060555665', 'Things Fall Apart', 'Chinua Achebe', 'Anchor', 1958, 'Fiction', 'A2-01', 2],
        ['9780439023528', 'The Hunger Games', 'Suzanne Collins', 'Scholastic', 2008, 'Fiction', 'A2-07', 5],
        ['9780316769488', 'Cosmos', 'Carl Sagan', 'Ballantine', 1980, 'Science', 'B2-05', 1],
        ['9780064400558', "Charlotte's Web", 'E. B. White', 'HarperCollins', 1952, 'Children', 'F1-01', 3],
        ['9781491950296', 'Designing Data-Intensive Applications', 'Martin Kleppmann', "O'Reilly", 2017, 'Technology', 'D2-03', 2],
    ];
    foreach ($books as [$isbn, $t, $a, $p, $y, $c, $s, $n]) {
        insert('books', [
            'isbn' => $isbn, 'title' => $t, 'author' => $a, 'publisher' => $p, 'year' => $y,
            'category_id' => $cats[$c], 'shelf' => $s,
            'description' => 'A well-loved title in the ' . $c . ' collection.',
            'total_copies' => $n, 'available_copies' => $n, 'is_active' => 1, 'created_at' => now(),
        ]);
    }
}
