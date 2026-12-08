<?php
declare(strict_types=1);
// Creates tables and seeds the first admin. Safe to run repeatedly.
require __DIR__ . '/../src/bootstrap.php';

try {
    migrate();
    echo "Database ready.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
