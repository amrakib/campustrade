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
npm run dev                   # in one terminal
php artisan serve             # in another, then open http://localhost:8000
```

`.env` holds secrets and is never committed. Keep `.env.example` up to date when adding settings.

## Tests

Tests run against the PostgreSQL database `campustrade_test` (see `phpunit.xml`), because the app
relies on PostgreSQL features such as exclusion constraints and row locks.

```bash
php artisan test
```

## Stack

| Layer     | Technology                                  |
|-----------|---------------------------------------------|
| Language  | PHP 8.3                                     |
| Framework | Laravel 12 (MVC), Breeze (Blade) auth       |
| Views     | Blade, Tailwind CSS 4, daisyUI 5, Alpine.js |
| Database  | PostgreSQL 16, Eloquent                     |
| Testing   | Pest                                        |
| Planned   | Laravel Reverb + Echo, SSLCommerz sandbox   |
