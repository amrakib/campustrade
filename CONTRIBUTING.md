# CONTRIBUTING.md

Guidance for anyone working in this repository.

## Project
CampusTrade: a campus marketplace where university students buy, sell and rent items and book peer
services. CSE470 Software Engineering project, team of four, four one-week sprints.
**Read `docs/SRS.md` first.** Features are numbered F1–F20 there; Section 5 says who owns which.
Schema: `docs/ERD.md`. Product context: `PRODUCT.md`. Setup: `README.md`.

## Stack and hard constraints
- PHP 8.3, Laravel 12 (MVC), Breeze (Blade) auth, Pest tests.
- Views: Blade + Tailwind CSS 4 + daisyUI 5 + Alpine.js, built with Vite.
- PostgreSQL 16 via Eloquent (tests also run on PostgreSQL: `campustrade_test`).
- Real-time: Laravel Reverb + Echo (in the SRS stack; not installed yet).
- Payments: SSLCommerz sandbox only.
- Pure server-rendered MVC. No React, Vue, Inertia or a separate frontend.
  MERN, Django and Flask are prohibited by the course.

## Structure (SRS 4.2)
- `app/Models`: data, relationships and status rules (e.g. `Order::transitionTo`).
- `app/Http/Controllers`: thin; validate with Form Requests (`app/Http/Requests`),
  authorize with Policies (`app/Policies`), delegate multi-step logic to services (`app/Services`).
- `resources/views`: Blade only displays data and collects input; no queries or business rules.
- `app/Enums`: status enums (string-backed); migrations mirror them as CHECK constraints.
- Business numbers live in `config/campustrade.php` (commission, hold minutes, expiry days).

## Rules
- Passwords hashed with bcrypt (Laravel default). CSRF on every form (`@csrf`).
- Server-side validation for every input; clear field-level error messages.
- Checkout, rental booking and wallet updates run inside `DB::transaction()`.
- F7: lock listings with `Listing::lockForCheckout()` (SELECT ... FOR UPDATE, id order).
- F11: never bypass the `rentals_no_overlap` exclusion constraint; turn SQLSTATE 23P01
  into a validation error (`Rental::isOverlapViolation`).
- Don't edit an already-shared migration; add a new one.
- Never invent user counts, reviews or testimonials; no university names or branding on public pages.

## UI
- Follow `docs/DESIGN.md` (summary) and `DESIGN.md` (full system).
- Tokens live in the `@theme` block and the daisyUI `campustrade` theme in `resources/css/app.css`.
  Reuse existing components (`.plate`, `.btn-paint`, `<x-listing-plate>`, `<x-icon>`) before adding new ones.
- Every page: responsive, with empty, loading and error states.

## Workflow
- Work on your own feature branch; small, clear commits. Push only when the team agrees.
- Never commit `.env` or secrets. Keep `.env.example` complete when adding settings.
- Ask the team before adding any Composer or npm package.
- Before committing: `php artisan test` (all green) and `vendor/bin/pint`.
- Reset demo data: `php artisan migrate:fresh --seed`.
