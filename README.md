# CampusTrade

Campus marketplace for university students to buy, sell, rent items and book peer services.
Built with Laravel 12 (MVC), Blade, Tailwind CSS 4, daisyUI 5, Alpine.js and PostgreSQL 16.
See [docs/SRS.md](docs/SRS.md) for the full requirements.

## Requirements

- PHP 8.3 with extensions `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `fileinfo`
- Composer 2
- PostgreSQL 16
- Node.js LTS (20+) and npm

No Docker, WSL or Sail needed.

## Setup

```bash
# 1. Create an empty PostgreSQL database (and one for tests)
#    psql -U postgres -c "CREATE DATABASE campustrade;"
#    psql -U postgres -c "CREATE DATABASE campustrade_test;"

# 2. Configure the environment
cp .env.example .env          # PowerShell: copy .env.example .env
#    Edit .env: set DB_PORT (5432 by default), DB_USERNAME and DB_PASSWORD

# 3. Install and run
composer install
php artisan key:generate
npm install
php artisan migrate --seed
php artisan storage:link       # serves uploaded listing images
npm run dev                   # in one terminal
php artisan serve --no-reload # in another, then open http://localhost:8000
```

If `php artisan serve` fails with "Failed to listen on 127.0.0.1:8000", keep the `--no-reload` flag:
on some Windows setups the default auto-reload mode cannot bind the port.

`.env` holds secrets and is never committed. Keep `.env.example` up to date when adding settings.

### Checkout (F7)

Unpaid checkouts hold their items for 15 minutes. A scheduled command frees them every minute, and
another completes handed-over orders after 24 hours (F8), so for demos run the scheduler beside the
server in a third terminal:

```bash
php artisan schedule:work
```

### Email verification

New accounts must open a link sent to their university email before they can buy, sell or make offers
(the seeded demo accounts are already verified). With `MAIL_MAILER=log` (the default) the email is written
to `storage/logs/laravel.log`: search it for `verify-email` and open that link. To send real email, set the
`MAIL_*` values in your own `.env` (see `.env.example`); never commit them.

### Sign in with Google

Students whose university email runs on Google (for example BRACU's `g.bracu.ac.bd`) can use
**Continue with Google**: their account is verified at once, with no email link. Personal Gmail and other
domains are refused, as at sign-up. To turn it on:

1. Google Cloud Console → APIs & Services → Credentials → Create OAuth client ID → Web application.
2. Authorised redirect URI: `http://localhost:8000/auth/google/callback` (add your real domain later).
3. Put the client ID and secret in your own `.env` as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, then restart `php artisan serve`.

Google only accepts `localhost` or a real domain as a redirect, so this works at `http://localhost:8000`,
not from a phone using the PC's Wi-Fi address.

### Emails (queue)

Only a few things are emailed, so students aren't flooded: a new paid order (to the seller), a cancellation (to both),
and a chat message still unread after 15 minutes. Emails go through the queue so no click waits for the mail server;
run a worker beside the server:

```bash
php artisan queue:work
```

Without it, emails wait in the `jobs` table and go out when it starts. With `MAIL_MAILER=log` they land in
`storage/logs/laravel.log`.

### Live updates (Reverb)

Badges, order and offer pages, listings and questions update without a refresh through Laravel Reverb.
Run it in one more terminal (if it isn't running, everything still works; pages just need a refresh):

```bash
php artisan reverb:start
```

The `REVERB_*` values in `.env.example` work as they are for local use. After changing them, rebuild the
assets (`npm run build`, or keep `npm run dev` running).

`PAYMENT_GATEWAY` in `.env` picks the payment driver: `fake` (default, a local test page with Pay, Fail
and Cancel) or `sslcommerz` (sandbox). Put the sandbox `SSLCOMMERZ_STORE_ID` and `SSLCOMMERZ_STORE_PASSWORD`
only in `.env`, never in committed files.

### Demo accounts (after seeding)

All seeded accounts use the password `password`.

| Role    | Email                    | Campus |
|---------|--------------------------|--------|
| Admin   | admin@campustrade.test   |        |
| Student | nusrat@g.bracu.ac.bd     | bracu  |
| Student | sadia@g.bracu.ac.bd      | bracu  |
| Student | tanvir@northsouth.edu    | nsu    |
| Student | rafiq@northsouth.edu     | nsu    |
| Student | farhan@iub.edu.bd        | iub    |
| Student | mehjabin@iub.edu.bd      | iub    |

Re-seed from scratch with `php artisan migrate:fresh --seed`.

## Tests

Tests run against the PostgreSQL database `campustrade_test` (see `phpunit.xml`), because the app
relies on PostgreSQL features such as exclusion constraints and row locks.

```bash
php artisan test
```

Suites: `Unit`, `Feature` (wrapped in transactions with RefreshDatabase) and `Concurrency`
(commits real rows so a second database session can test the F7 checkout row lock; it cleans up after itself).
The database rules (F11 exclusion constraint, CHECKs, partial unique indexes) are covered in `tests/Feature/Database`.

See [docs/ERD.md](docs/ERD.md) for the schema and [docs/DESIGN.md](docs/DESIGN.md) for the design system.

## Contributing

Read [CONTRIBUTING.md](CONTRIBUTING.md) before your first commit: the rules, what is already built,
and where your feature plugs in.

### Local tool settings

Personal editor and tool config stays on your machine, never in git. If one of your tools reads a
project-instructions file, create it yourself in the project root with this single line, so it
loads the shared rules:

```
@CONTRIBUTING.md
```

Then list that file in `.git/info/exclude` (your personal, uncommitted ignore list, same format as
`.gitignore`) so it is never committed.

## Stack

| Layer     | Technology                                  |
|-----------|---------------------------------------------|
| Language  | PHP 8.3                                     |
| Framework | Laravel 12 (MVC), Breeze (Blade) auth       |
| Views     | Blade, Tailwind CSS 4, daisyUI 5, Alpine.js |
| Database  | PostgreSQL 16, Eloquent                     |
| Testing   | Pest                                        |
| Real-time | Laravel Reverb + Echo                       |
| Payments  | SSLCommerz sandbox                          |
