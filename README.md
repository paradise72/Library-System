# Athenaeum Library System

A PHP 8.3 library management system with three roles, MySQL, and Docker. No Composer dependencies.

## Run with Docker

```bash
cp .env.example .env      # edit passwords first
docker compose up -d --build
```

Open <http://localhost:8080>. The app container waits for MySQL, creates the tables and seeds the first admin automatically.

| Role      | Email                   | Password       |
|-----------|-------------------------|----------------|
| Admin     | admin@library.test      | Admin@12345    |
| Librarian | librarian@library.test  | Password@123   |
| Client    | client@library.test     | Password@123   |

The librarian and client accounts, plus 12 sample books, exist only while `SEED_DEMO=1`.
**For production set `SEED_DEMO=0` and change `ADMIN_EMAIL` / `ADMIN_PASSWORD` before the first start.**
(Seeding runs only when the users table is empty; to re-seed, `docker compose down -v`.)

## Roles

**Client** (can self-register at `/register`)
- Browse and search the catalogue, borrow a book (subject to the loan limit), return books
- See due dates, overdue status, accrued and recorded fines

**Librarian**
- Register / edit / withdraw / delete books, manage copies and categories
- Lend books to clients, record returns, mark fines as paid
- Transactions ledger with filters (on loan, overdue, returned, unpaid fines)
- Track each book: live availability plus full loan history
- View clients and their current loans

**Admin** (everything a librarian can do, plus)
- Create users, assign roles, edit, deactivate/reactivate
- Lending rules: loan period, max books per client, late fine per day, currency, library name
- Activity log (audit trail)

## Lending rules
- A client cannot borrow while holding an overdue book, or the same title twice, or beyond the limit.
- Stock is decremented atomically, so two people can't take the last copy.
- Fine = days overdue × daily rate, fixed when the book is returned.

## Security
Password hashing (bcrypt via `password_hash`), CSRF tokens on every POST, prepared statements everywhere, escaped output, session regeneration on login, login throttling, role checks on every route, and deactivated users are logged out immediately.

## Local development without Docker
```bash
DB_DRIVER=sqlite SEED_DEMO=1 php bin/migrate.php
DB_DRIVER=sqlite php -S localhost:8000 -t public public/index.php
```

## Layout
```
public/        web root (index.php front controller, assets)
src/           db, auth, helpers, lending logic, schema, routes
src/controllers/  account, books, loans, dashboards, admin
views/         PHP templates
docker/        entrypoint (waits for DB + migrates), php.ini
```

## Ideas for next steps
Book reservations/holds, renewals, email reminders for due dates (cron container), cover image uploads, CSV export of transactions, HTTPS via a reverse proxy (Caddy/Traefik).
