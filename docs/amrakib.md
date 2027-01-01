# Development log: G.M. Araf Mahfuz Rakib (branch `amrakib`)

This is my personal log of how I built my part of CampusTrade. It is written so that I can re-read it later and explain each step: what was built, why, which files, how a request moves through Laravel's MVC, which commands were run, what went wrong, and what to study.

Facts come from `git log`, the commits and the files in the repository. Anything I could not verify from those is marked **assumption**. Commands in this log were run on my machine. No passwords, keys or `.env` values are recorded here.

My SRS module: **Buying Flow**, which covers F6 Shopping Cart, F7 Checkout and Payment, F8 Order Tracking, F9 Offers and Negotiation, and F10 Meetup and Handover Code.

## Contents

1. [Repository start](#1-repository-start)
2. [Laravel scaffold](#2-laravel-scaffold)
3. [Database design (ERD)](#3-database-design-erd)
4. [Migrations, models, factories, seeders and tests](#4-migrations-models-factories-seeders-and-tests)
5. [Product context and design system](#5-product-context-and-design-system)
6. [Landing page](#6-landing-page)
7. [Publishing to GitHub](#7-publishing-to-github)
8. [Team rules, ignore files and this log](#8-team-rules-ignore-files-and-this-log)
9. [Animations and login/register redesign](#9-animations-and-loginregister-redesign)
10. [Glossary](#glossary)

---

## 1. Repository start

**Date / commits:** 2026-11-20, `9ef7f06` Initial commit, `19b60a1` Add SRS, `e127001` and `552ac8c` remove and ignore Zone.Identifier files.

**What:** The GitHub repository was created with a README, a `.gitignore`, and the SRS (`docs/SRS.md`, the original `.docx`, and the MVC diagram `docs/media/image1.png`).

**Why:** The SRS is the contract for the whole project; every later decision points back to it.

**Problems:** `*Zone.Identifier` files are extra files Windows attaches to downloaded files. They were committed by accident, then deleted and ignored. (**Assumption:** the files came in when the SRS files were copied from a download or from WSL.)

**Concepts to review:** `.gitignore` patterns; why you never commit OS or editor junk files.

---

## 2. Laravel scaffold

**Date / commit:** 2026-11-20, `8bc1cdc`. Supports: the project setup every feature needs (SRS 4.1).

> Note: SRS Section 5 lists "project setup, migrations, seed data" as **Arnab's** Sprint 1 task. Entries 2–4 were done on my branch before we noticed this, and the team should agree on how it is credited.

**What was built**
- A Laravel 12 application inside the existing repo, keeping `docs/` and `README.md`.
- Laravel Breeze (Blade version, Pest tests): login, register, password reset, email verification, profile pages.
- PostgreSQL connection (port 5433 on my machine), Tailwind CSS 4, daisyUI 5 and Alpine.js.
- Tests run against a separate PostgreSQL database `campustrade_test`.

**Why it was done this way**
- `composer create-project` needs an empty folder, but the repo already had files. So the project was created in a temporary folder and copied in, leaving out `vendor/`, `.env` and the SQLite file.
- **Tailwind 4 instead of 3.** Breeze installs Tailwind 3, but daisyUI 5 only works with Tailwind 4. In Tailwind 4 the "config" is a `@theme` block inside `resources/css/app.css`, not `tailwind.config.js`.
- **Tests on PostgreSQL, not SQLite.** Later steps rely on PostgreSQL-only features (exclusion constraints, row locks), which SQLite cannot test.
- Rejected: Docker/Sail (the team runs without Docker), and keeping Tailwind 3 (it would block daisyUI 5).

**Files**
- `composer.json`, `package.json`: PHP and JavaScript dependencies.
- `app/Http/Controllers/Auth/*`, `resources/views/auth/*`: Breeze's login, register and related controllers and views.
- `routes/web.php`, `routes/auth.php`: URL → controller mappings.
- `resources/css/app.css`, `vite.config.js`: Tailwind 4 + daisyUI through the Vite plugin.
- `phpunit.xml`: tests use `DB_CONNECTION=pgsql`, `DB_DATABASE=campustrade_test`.
- `.env.example`: every setting with an empty password; `.env` (git-ignored) holds the real values.
- `README.md`: setup steps for teammates.

**Commands**
```
composer create-project laravel/laravel:^12.0 <temp folder>
composer install
composer require laravel/breeze --dev
php artisan breeze:install blade --pest
npm uninstall tailwindcss autoprefixer postcss
npm install -D tailwindcss@^4 daisyui@^5
php artisan key:generate
php artisan migrate
php artisan test          # 25 Breeze tests passed
npm run build
php artisan serve         # /, /login, /register returned 200
```

**Problems and fixes**
- The database `campustrade` did not exist on the server, so it was created, along with `campustrade_test`.
- `php` was not on the Git Bash PATH (it comes from Laravel Herd), so PHP commands were run in PowerShell.

**Concepts to review:** what `composer` and `npm` each install; `.env` vs `.env.example`; `php artisan`; Vite; Breeze; why tests use a separate database.

---

## 3. Database design (ERD)

**Date / commits:** 2026-11-20, `4619800` (ERD proposal), `5ffe49c` (sync with implemented columns). Supports: F1–F20.

**What:** `docs/ERD.md` has Mermaid diagrams of every table and relationship, a table-to-feature map, and the PostgreSQL rules for F7 and F11.

**Why / key decisions**
- The SRS lists 23 entities. Four were missing and were added:
  - `order_status_histories` (F8 needs every status change time-stamped)
  - `admin_actions` (F19 audit log)
  - `wallet_transactions` (F20 needs a ledger, not only a balance)
  - `listing_views` (F5 needs viewing history)
- **One checkout = one payment + one order per seller.** Meetups, handover codes, reviews and wallet credits all belong to a single seller, so a multi-seller cart must split into one order per seller.
- **`pending_payment` order state.** The SRS lifecycle starts at Placed, but an order must exist while SSLCommerz is processing the payment.
- Approved defaults (ERD section 8):
  - an order completes when the buyer confirms, or automatically 24 h after handover
  - rentals and services are paid through SSLCommerz
  - rental deposits are refunded to the renter's wallet
  - the trust score is a Bayesian average
  - listings are single-unit
  - rental dates count both the first and last day
  - coupons apply to the whole checkout
  - commission is 5 % (config)

**Files:** `docs/ERD.md`.

**Concepts to review:** primary key, foreign key, one-to-many vs one-to-one, polymorphic relationships, why a ledger table beats a single balance column.

---

## 4. Migrations, models, factories, seeders and tests

**Date / commits:** 2026-11-20:
- `cd310b6`: schema
- `80ec122`: models
- `115604d`: factories, seeders, tests

Supports: all features at the data level. The parts directly in my module:
- `cart_items` (F6)
- `payments` and `Listing::lockForCheckout` (F7)
- `orders` and `Order::transitionTo` (F8)
- `offers` (F9)
- `meetups` and the handover-code columns (F10)

**What was built**
- **4 migrations** (one per module) creating 23 tables, plus columns added to the default `users` table.
- **19 enums** in `app/Enums` (e.g. `OrderStatus`, `ListingStatus`), each a fixed list of allowed values.
- **26 Eloquent models** in `app/Models` with relationships and status rules.
- **Factories** for every model, plus `CategorySeeder` and `DemoSeeder` (13 users, 24 listings, orders, a rental, offers, a chat, reports, coupons).
- **Tests:** `tests/Feature/Database/*` (constraints, order lifecycle, rental overlap) and `tests/Concurrency/CheckoutLockTest.php`.
- `config/campustrade.php`: the business numbers (commission, 15-minute hold, 30-day expiry, 48-hour offers, 5 handover attempts).

**Why / key decisions**
- **F11 no double-booking is enforced by PostgreSQL itself.** A generated `period daterange` column plus `EXCLUDE USING gist (listing_id WITH =, period WITH &&) WHERE (status <> 'cancelled')`. Even two requests at the same moment cannot both succeed. Needs the `btree_gist` extension.
- **F7 no double-selling uses row locking.** `Listing::lockForCheckout($ids)` runs `SELECT ... FOR UPDATE` in id order inside a transaction. A second buyer waits, then sees the item as reserved. Ordering by id prevents deadlocks.
- **F8 lifecycle rules live in the model.** `OrderStatus::allowedTransitions()` lists the legal moves, and `Order::transitionTo()` refuses anything else (`InvalidOrderTransition`) and writes a history row.
- **CHECK constraints** as a safety net:
  - money is never negative
  - a wallet balance never goes below 0
  - a listing has at most 5 images
  - ratings are 1–5
  - a buyer is never also the seller
- **Partial unique indexes:**
  - one open offer per buyer per listing
  - one booking per service slot per date
- **Append-only audit log:** a trigger rejects UPDATE and DELETE on `admin_actions`.
- **Security:** `role`, `trust_score` and the suspension fields are not mass-assignable, so a form cannot make someone an admin.
- Rejected: native PostgreSQL ENUM types (hard to change later); checking overlaps only in PHP (race conditions).

**Files (one line each)**
- `database/migrations/2026_11_20_100001_create_listing_tables.php`: categories, listings (with full-text `search_vector`), images, wanted requests, views.
- `.../100002_create_buying_tables.php`: cart_items, coupons, payments, offers, orders, order_items, order_status_histories, meetups. **(My module.)**
- `.../100003_create_rental_and_service_tables.php`: rentals (exclusion constraint), service slots and bookings, wishlists.
- `.../100004_create_trust_and_payout_tables.php`: conversations, messages, notifications, reviews, reports, admin_actions, wallets, wallet_transactions, payout_requests.
- `app/Models/Order.php`: `transitionTo()`, history on create. **(My module, F8.)**
- `app/Models/Listing.php`: `scopeActive`, `scopeSearch`, `hasActiveOrder`, `lockForCheckout`.
- `app/Models/Rental.php`: inclusive day count, overlap-violation detection.
- `app/Models/User.php`: roles, suspension, `recalculateTrustScore()`.
- `app/Exceptions/InvalidOrderTransition.php`: the error for an illegal status change.
- `app/Providers/AppServiceProvider.php`: morph map (`'order'` instead of a class name) and strict models in development.
- `database/factories/*`, `database/seeders/*`: fake and demo data.

**Commands**
```
php artisan migrate:fresh --seed     # rebuild every table and load demo data
php artisan migrate:rollback         # proves the down() methods work
php artisan test                     # 56 tests passed at this stage
php artisan test --testsuite=Concurrency
vendor/bin/pint                      # code formatter
```

**Problems and fixes**
- **Function already exists on re-run.** `migrate:fresh` drops tables but not functions, so the trigger function now uses `CREATE OR REPLACE`.
- **Factory overrides arrived too late.** A factory state read `listing_id` before `create([...])` overrides were applied, so a Factory object was passed into a query. Fix: make state values lazy closures.
- **Date and time glued together.** Concatenating a date object with a time string gave an invalid value. Fix: `Carbon::parse($date)->setTimeFromTimeString($time)`.
- **Wrong error for end before start.** The generated `daterange` raised its own error before the CHECK could report the problem. Fix: `CASE WHEN end_date >= start_date THEN daterange(...) END`.
- **Dates one day off.** The app was in UTC, so rental dates came out a day early. Fix: `APP_TIMEZONE=Asia/Dhaka`.
- **Rows invisible to the second session.** The lock test needs data committed for real, because a second database session cannot see rows inside RefreshDatabase's rolled-back transaction. It lives in its own `Concurrency` suite and cleans up after itself.

**Concepts to review:** migrations (`up`/`down`); Eloquent relationships (`belongsTo`, `hasMany`, `morphTo`); enums and casts; mass assignment and `$fillable`; factories vs seeders; transactions; `SELECT ... FOR UPDATE`; exclusion constraints and GiST; partial indexes; triggers; Pest tests.

---

## 5. Product context and design system

**Date / commits:** 2026-11-20, `6d0a5a3` (PRODUCT.md, DESIGN.md, docs/DESIGN.md) and `efa9659` (tokens, font, components). Supports: the UI of every feature (SRS 3.3, NFR-4).

**What was built**
- `PRODUCT.md`: users, purpose, positioning and brand rules:
  - students from any university
  - university-neutral pages
  - no invented user counts or reviews
  - guests may browse, an account is needed to act
- **Design direction "Rickshaw Enamel"**, chosen from options on a decision page. Every listing is a hand-painted enamel tin plate:
  - one font, Bricolage Grotesque (self-hosted in `resources/fonts`)
  - palette: ink, tin, bottle green, rani pink, marigold, cobalt
  - radius: 0.875rem plates, 0.625rem controls
  - Tailwind's 4px spacing steps
- Shared components:
  - `.plate`, `.btn-paint` (inverts when pressed; disabled is hatched)
  - `.chip`, `.ornament-band`, `.tape` (reserved), `.stamp` (handed over), `.sign-paint` (painted titles)
  - Blade components `<x-listing-plate>`, `<x-icon>`, `<x-wordmark>`
  - layout `<x-site-layout>`

**Why**
- The brief asked for a distinctive, polished UI rather than a template. I picked the direction from candidates drawn from students' own world, to avoid the default "white page with blue buttons".
- States are shown by **pattern, not just colour** (tape, hatching, stamp), so they stay readable on low-end phones and for colour-blind users.
- Light theme only, because it is used on phones outdoors and in bright classrooms.

**Files**
- `resources/css/app.css`: `@theme` tokens, daisyUI `campustrade` theme, world components.
- `resources/js/app.js`: Alpine component `handoverDemo`.
- `app/View/Components/SiteLayout.php` and `resources/views/layouts/site.blade.php`: public layout (nav, mobile menu, footer).
- `resources/views/components/*.blade.php`: listing plate, icons, wordmark.
- `DESIGN.md` (full system), `docs/DESIGN.md` (short team summary).

**Concepts to review:** Tailwind 4 `@theme`; daisyUI themes; Blade components (anonymous vs class-based); `@props`; slots; Alpine `x-data`, `x-show`, `@click`.

---

## 6. Landing page

**Date / commits:** 2026-11-20, `4befe0e` (page) and `8491a47` (seeded images, demo data cleanup). Supports: entry point for everyone. It previews F6 (cart), F7 (15-minute reservation), F10 (handover code), F11 (booked dates) and F13 (slots). Its simple search overlaps Arnab's F2.

**What was built**
- **Opening screen:** a working search (keyword + category) over real listings.
- **Hero demo:** the newest listing plays Available → Reserved 15:00 → handover code → "Handed over" stamp once, and every step is also a button.
- **Fresh on campus:** real listings with category chips, pagination and empty states.
- **Three ways to trade:**
  - real rental booked dates
  - real tutoring slots
  - a cart preview
- **Safer than a group chat:** shown as tape, a code plate, a notice plate and a stamp.
- Seeded listings got painted placeholder images, one drawn object per listing.

**How a request flows through MVC**
1. The browser sends `GET /?q=calculator&category=electronics`.
2. `routes/web.php` maps `/` to `LandingController` (single-action controller, named route `home`).
3. Laravel builds `LandingSearchRequest` (a Form Request) and validates `q` (max 100 chars) and `category` (must exist). On failure it redirects to the clean home page with an error, never back to the same bad URL, which avoids a redirect loop.
4. The controller asks the **model** for data:
   - `Listing::active()->with([...])->search($terms)->paginate(8)`
   - the newest sale listing for the demo
   - a rent listing with upcoming bookings
   - a service listing with this week's slots

   `with([...])` eager-loads relations to avoid the N+1 query problem.
5. It returns `view('landing', [...])`. The **Blade view** only displays the data, using `<x-site-layout>` and `<x-listing-plate>`.
6. The HTML reaches the browser. Alpine.js runs the demo animation; it needs no server calls.

**Files**
- `app/Http/Controllers/LandingController.php`: gathers listings and examples for the page.
- `app/Http/Requests/LandingSearchRequest.php`: validates the search; `terms()` and `category()` helpers.
- `routes/web.php`: `Route::get('/', LandingController::class)->name('home')`.
- `resources/views/landing.blade.php`: the page.
- `resources/views/welcome.blade.php`: deleted (the old Breeze page).
- `tests/Feature/LandingPageTest.php`: 6 tests (search, category filter, empty states, bad category, signed-in greeting).
- `database/seeders/DemoSeeder.php`: painted SVG placeholders; `database/factories/UserFactory.php`: plain first and last names.

**Commands**
```
npm run build
php artisan serve                    # open http://127.0.0.1:8000
php artisan test --filter=LandingPage
php artisan migrate:fresh --seed     # regenerates the placeholder images
php artisan storage:link             # serves storage/app/public at /storage
```

**Problems and fixes**
- **Fixes from the design review** ("fix", then "ship" after the fixes):
  - headings changed to painted caps
  - pictures matched to each listing (a mouse had been drawn as a calculator)
  - an honest caption ("The timer and code are a demonstration")
  - a full painted frame around the hero on large screens
  - prices aligned across each row
  - a two-column board on phones
- **University name in seed data.** A seeded title named a real university ("BRAC University hoodie"), which broke the university-neutral rule. Renamed.
- **Fake names with titles.** Faker added prefixes ("Miss", "Prof.") to fake names, and the plate shows only the first word. Fixed with `firstName() . ' ' . lastName()`.
- **Garbled file encoding.** PowerShell 5.1 re-saved `app.js` with a byte-order mark and garbled characters. Fixed, and files are now edited with tools that keep UTF-8 intact.

**Concepts to review:** routes and named routes; single-action controllers (`__invoke`); Form Requests (`rules`, `messages`, `$redirectRoute`); query scopes; eager loading and N+1; pagination (`withQueryString`); Blade `@foreach`, `@if`, `@guest`; feature tests (`$this->get('/')->assertSee(...)`).

---

## 7. Publishing to GitHub

**Date:** 2026-11-20. No new commit. `amrakib` and `main` both point to `8491a47`.

**What:** The `amrakib` branch was pushed to GitHub, then `main` was fast-forwarded to it and pushed.

**Why:** Faculty can see the work on `main` and the `amrakib` branch.

**Checks done first:**
- `git fetch` showed GitHub `main` had no new commits, so a fast-forward was safe.
- `.env` and the database password are in no commit.

**Commands**
```
git fetch origin
git push -u origin amrakib
git checkout main
git merge --ff-only amrakib
git push origin main
git checkout amrakib
```

**Concepts to review:** branches; fast-forward merge vs merge commit; pull requests (a visible merge record for faculty, an option for next time); `git push -u`.

---

## 8. Team rules, ignore files and this log

**Date / commits:** 2026-11-20:
- `d2e6d6c`: `CONTRIBUTING.md`
- the commit that added this file

**What**
- `CONTRIBUTING.md`: shared, tool-neutral rules for all teammates (stack, MVC structure, security, transactions, UI, workflow).
- `docs/amrakib.md`: this log. I update it after every feature.

**Concepts to review:** `.gitignore` in subfolders; why per-machine files should not be committed.

---

## 9. Animations and login/register redesign

**Date / commit:** 2026-11-20, "Add motion and redesign login and register pages". Supports: UI polish (NFR-4); shows F7 and F10 in motion.

**What was built**
- **Landing motion:**
  - the headline is painted on (a clip-path wipe), then its letter shade drops in
  - the text and search rise in one after another
  - the demo plate swings in like a tin sign being hung
- **Demo motion:**
  - a sliding ink marker between the four steps
  - the tape wipes across, the code plate lifts, the stamp lands
- **Scroll motion:** listing plates flip up like signs, and the safety objects act out their job once.
- **Login and register redesigned:**
  - a framed green panel (tape, code, stamp) beside a white form plate with a painted heading
  - a show/hide password toggle (`<x-password-input>`) and an animated focus ring
  - an error nudge and a "Logging in…" state
- **Shared form components restyled.** The forgot, reset, verify and confirm pages got headings.
- **Page transitions:** View Transitions morph the form plate between login and register (Chrome and Edge).

**Why**
- The pages lacked animation and the login page looked bland.
- The motion follows the design world (painted, hung, taped, lifted, stamped) rather than generic fades.
- Rules followed:
  - hover never moves an element
  - content stays visible if JavaScript fails (hidden start states need the `.js` class on `<html>`)
  - `prefers-reduced-motion` removes the movement but keeps the state changes

**Files**
- `resources/css/app.css`: the Motion section at the end.
- `resources/js/app.js`: `revealOnScroll()`.
- `resources/views/layouts/guest.blade.php` and `app/View/Components/GuestLayout.php` (`title` prop; `heading` and `intro` slots).
- `resources/views/auth/*.blade.php`.
- `resources/views/components/password-input.blade.php` (new) and the restyled form components.

**How it flows (MVC):** unchanged. Breeze's `AuthenticatedSessionController` and `RegisteredUserController` still handle login and register. Only the views changed, so the Breeze tests still pass (62 passed).

**Commands:** `npm run build`, `php artisan test`, `vendor/bin/pint`, and the design tool's `motion-capture` (frames of each animation, normal and reduced motion).

**Problems**
- **The capture tool can't record everything.** It cannot capture page-load animations or page-to-page transitions.
- **The demo was off-screen in the capture.** At its 1000px viewport the demo is below the fold, so it scrolls with ArrowDown first.
- **The stamp text wrapped.** Fixed with `white-space: nowrap`.
- **The motion review didn't finish.** It needs rerunning.

**Next task:** an artistic illustrated background for the login and register pages, based on a reference image: thin line-art campus objects (towers, columns, books, bicycles, microscopes, tea cups, handshakes, market stalls) in muted pink, green and yellow on the tin ground.

**Concepts to review:** `@keyframes` and `animation`; `clip-path`; transform vs layout properties; `prefers-reduced-motion`; IntersectionObserver; View Transitions; Alpine `:class`, `:style`, `@submit`; Blade component slots and props.

---

## 10. Illustrated auth background, scroll motion and button delight

**Date / commit:** 2026-11-20, "Add illustrated auth background, scroll motion and painted controls".

**What was built**
- **`<x-campus-doodles>`:** hand-drawn SVG line art behind the login and register pages, in muted palette colours, based on my reference image:
  - towers, columns, books, bicycles
  - microscopes, tea cups, handshakes, market stalls

  Each object draws itself once on load (stroke-dashoffset animation, `pathLength="1"`).
- **Scroll-linked motion on the landing page** (CSS scroll-driven animations, Chrome and Edge only; other browsers keep the IntersectionObserver reveals):
  - a hazard-tape progress bar under the nav
  - section headings painted on as you scroll
  - ornament bands that roll sideways
  - the hero receding as you leave it
  - the Buy, Rent and Book demos rising in sequence
- **Painted controls:**
  - buttons and chips get a sign-painter's highlight glint on hover, and button arrows nudge forward
  - buttons sink slightly when pressed
  - text links get a marigold brush-stroke underline that draws in
  - listing plates roll their ornament strip on hover

**Why:** I found plain colour or position changes and basic scrolling too plain. Each effect uses the design world's materials (paint, enamel, tape) rather than generic effects.

**Files**
- `resources/css/app.css`: the "Delight" and "Scroll-linked motion" sections.
- `resources/views/components/campus-doodles.blade.php` (new).
- `resources/views/layouts/guest.blade.php`, `layouts/site.blade.php`, `landing.blade.php`, `auth/login.blade.php`, `auth/register.blade.php`.

**Problems:** the motion reviewer hit the usage limit again, so the motion has no independent verdict yet.

**Concepts to review:** CSS scroll-driven animations (`animation-timeline: scroll()` / `view()`, `animation-range`); `@supports`; SVG `pathLength` and `stroke-dashoffset`; CSS pseudo-elements (`::before`).

---

## 11. Category picker, in-place filtering, bold navbar, livelier buttons

**Date / commit:** 2026-11-20, "Filter listings in place, painted category picker, bold navbar". Committed locally; **not pushed until I test and approve** (new rule).

**User feedback:**
- the native category menu looked bad
- choosing a category reloaded the whole page
- the navbar looked muted
- the button animation was too fast; colour change and a pop-up are welcome

**What was built**
- **`<x-category-select>`:** a painted dropdown (Alpine listbox) with arrow keys, Enter and Esc. Picking a category applies it straight away.
- **In-place filtering.** Chips, search, pagination and "Clear" load only the listings board, with no full reload:
  - JavaScript `fetch`es the same URL with the header `X-Fragment: fresh`
  - `LandingController` then returns only `partials/landing-fresh.blade.php`
  - the new HTML replaces the old board with a View Transition
  - the URL updates with `history.pushState`, so Back works (`popstate`)
  - any error falls back to a normal page load
- **Navbar:** lamp-black with a painted pink and yellow rule underneath.
- **Buttons:** a slower glint (1.15 s), plus a colour change, a 3px lift and a deeper shadow on hover; they press down on click. Chips turn marigold and lift on hover.

**How it flows (MVC)**
1. A chip is clicked, and `app.js` intercepts it.
2. `GET /?category=electronics` is sent with the `X-Fragment` header.
3. The route goes to `LandingController`, and `LandingSearchRequest` validates the input.
4. The model query runs (`Listing::active()->...->paginate()`).
5. The controller returns only the partial view, which is the "View" for that request.
6. The browser swaps that piece of the page.

The server still renders all the HTML (pure MVC, no SPA framework).

**Problems and fixes**
- **A blank strip appeared above the navbar.** The new button CSS was written outside Tailwind's `@layer`, so it overrode `sr-only` on the hidden "Skip to content" link, which then took up 44px. Fixed by moving the rules into `@layer components`. Lesson: rules outside a layer beat every layered rule, including utilities.
- **Motion capture couldn't run** on the landing page any more, because scroll-linked animations never "rest". Screenshots were used instead.

**Test:** `tests/Feature/LandingPageTest.php` gained a fragment test (63 tests pass).

**Follow-up fixes after I tested:**
- **Lifted chips were cut off at the top.** The scrolling chip row clips its content, so it now has vertical padding.
- **The dropdown appeared under the text below it.** Entrance animations give each element its own stacking context, so the search form now has `relative z-20`.
- **The demo step buttons had no hover animation.** They now grow a tin pill behind the label (`.step-btn::before`, scale 0.55 to 1), lift 1px, and press to 94%.

**Deferred to a teammate:** sorting (newest, price low→high, price high→low) belongs to **F2 Search, Filter and Sort (Arnab, Sprint 2)** and was left for his browse page, to avoid another overlap.

**Listings per page (added later, my choice):**
- **What:** a "Show 8 / 16 / 24" control beside the listing count. It loads in place like the chips and keeps the search and category.
- **Validation:** `LandingSearchRequest::PER_PAGE_OPTIONS` and the rule `in:8,16,24` mean only those values are accepted. Anything else redirects with an error, so nobody can request 500 rows.
- **Where it's used:** the controller passes `$request->perPage()` to `paginate()`, and every board link carries `per_page` (left out when it's the default 8).
- **Tests:** 2 new (65 total).

**Concepts to review:** `fetch` and request headers; `history.pushState` / `popstate`; partial views; the `Vary` header; CSS cascade layers (`@layer`); ARIA listbox pattern.

---

## 12. Logo, navbar tab and curving scroll line

**Date / commits:** 2026-11-20, `38f35bf` … `ec53b40` (local; pushed only after I test and approve).

**What was built**
- **Logo:** the riveted "Campus | Trade" plate with a painted graduation cap on its corner, inspired by a reference image I supplied (its stacked text style was not copied).
  - The cap drops onto the sign when the page loads.
  - On hover the cap tilts left and slides down, the plate tilts, and a glint sweeps across it.
- **Navbar:** lamp-black, with a painted rule (3px marigold over 4px rani). Under the logo it dips into a tab, and the rule bends down around the tab in soft S-curves.
- **Scroll-progress line:** a yellow line that follows the navbar edge and its curves, filling as you scroll.

**How the curve works**
- **Tab body:** `.hood-tab::before` is a black box with a straight bottom. Its painted bands are offset box-shadows.
- **The bends:** two `.hood-shoulder` SVGs, each drawn with two circular arcs (radius 20.68px over 36px, a 21px drop).
- **Why arcs:** the colour bands are parallel copies (offsets) of the curve, and an offset of a circular arc is another circular arc. So yellow and pink stay parallel the whole way round.
- **The progress line:** an SVG path built in `app.js` (`layoutHoodProgress()`) from the logo tab's measured position, rebuilt on resize. It fills with `stroke-dashoffset` driven by `animation-timeline: scroll(root)`.

**Problems and fixes**
- **The first bends were too tight.** The tab's corner radius made its sides start curving before the shoulder joined them, leaving a dark wedge. The gentle S-curve design replaced it.
- **A 1px yellow sliver showed inside the tab.** The tab fill now covers the navbar rule completely.
- **A stray yellow line on phones.** A patterned band under the navbar swallowed the rule's pink half; the band was removed.
- **The curve was cut off at the left edge on phones.** The navbar got more left padding.
- **Files changed outside the edits.** Mid-task, part of the tab CSS and the shoulder SVGs were changed outside my edits (not explained). The section was rebuilt as one consistent block.

**Concepts to review:** SVG arcs (`A rx ry rotation large-arc sweep x y`); offset curves; `getBoundingClientRect`; `ResizeObserver`; CSS `box-shadow` offsets; `pathLength` with `stroke-dasharray`.

---

## 13. F6 Shopping Cart (my Sprint 1 feature)

**Date / commits:** 2026-11-20, `ff143cf` (service), `583e402` (controller), `29a1425` (UI), plus this log. Design: `docs/design/f6-shopping-cart.md`. Supports **F6** (SRS FR-6) and prepares **F7** checkout.

**What was built**
- **Adding items:** students add sale items to a cart from the landing board, and remove them on `/cart`.
- **Refusals,** each with a clear message:
  - their own item
  - a sold or reserved item
  - a rent or service listing
  - a suspended student

  Adding the same item twice keeps one copy.
- **The cart page:**
  - items grouped by seller, because F7 makes one order and one meetup per seller
  - a subtotal per seller, and a total recalculated on the server after every change
  - items that sell while in the cart stay listed with hazard tape and are left out of the total
- **Navbar:** a cart icon with a live count, on desktop and phones.
- **No page reloads:** adding and removing update in place; the forms still work without JavaScript.

**Why it is built this way**
- **The rules live in one service class** (`CartService`), so the controller stays thin (SRS 4.2) and F7 can reuse them.
- **Money is in whole poisha** (Tk × 100) as integers, so totals are exact. Floating-point money can be off by fractions.
- **In-place updates use server-rendered HTML fragments** (the `X-Fragment: cart` header), the same idea as the landing filters. The server stays the only place totals are calculated, which is pure MVC. Rejected: a JSON API with totals in JavaScript (logic in two places), and full page reloads.

**How a click flows through MVC**
1. "Add to cart" submits a form to `POST /cart` with `listing_id`. JavaScript sends it with the header `X-Fragment: cart`.
2. The route is `cart.store`, behind the `auth` middleware, so guests go to login.
3. `AddToCartRequest` checks that `listing_id` exists.
4. `CartController@store` calls `CartService::add()`, which checks the rules. If one fails it throws `CartRefusal`, and the controller turns that into a 422 response with the message, or a normal validation error without JavaScript.
5. The **Model** `CartItem` row is created through `$user->cartItems()`.
6. The **View** `cart/partials/added.blade.php` returns the new button and the new count. JavaScript replaces the matching elements by id.

   Removing works the same way: `DELETE /cart/{cartItem}`, checked by **Policy** `CartItemPolicy::delete` (only the owner), returning the recalculated cart board.

**Files**
- `app/Services/CartService.php`: the add, remove, count and summary rules.
- `app/Services/CartSummary.php`: the grouped totals, plus `money()` formatting.
- `app/Exceptions/CartRefusal.php`: the refusal messages.
- `app/Http/Controllers/CartController.php`: index, store and destroy, with full-page and fragment answers.
- `app/Http/Requests/AddToCartRequest.php`: input validation.
- `app/Policies/CartItemPolicy.php`: only you can remove your own items.
- `app/Models/CartItem.php`: `isAvailable()`.
- `app/Providers/AppServiceProvider.php`: a view composer that gives the navbar its cart count.
- `resources/views/components/add-to-cart.blade.php`: the button and its states.
- `resources/views/cart/*`: the page, the board, and the count and response fragments.
- `resources/js/app.js`: the in-place submit and the swap by id.
- `resources/css/app.css`: row slide-out, total highlight, badge pop.
- `routes/web.php`: the three cart routes.
- Tests in `tests/Feature/Cart/`: 23 cart tests (90 in the whole suite).

**Commands:** `php artisan test --filter=Cart`, `php artisan test`, `npm run build`, `vendor/bin/pint`.

**Problems and fixes**
- **Test users were missing a column.** Strict models refused to read the `suspended_at` column on users made by the factory, inside requests. The factory now sets it to null.
- **The count included sold-out sellers.** "3 items from 4 sellers" counted a seller whose only item had sold. A test was written first, then the count fixed.
- **The cart was too wide on phones.** Long titles widened the cart past the screen; fixed with `minmax(0,1fr)` and two-line titles.
- **Apostrophes are escaped.** Blade turns `'` into an HTML entity, so the test compares escaped text.

**Concepts to review:** service classes; custom exceptions; Form Requests vs business rules; Policies and `Gate::authorize`; view composers; Blade components with props; `fetch` with `FormData` and `_method=DELETE`; integer money; testing with `actingAs` and `withHeader`.

**Independent review and fixes (commit `e0e0439`).** A fresh code review found no critical problems and four important ones, all fixed:
- **Out-of-order responses:** cart requests now run one at a time, so a stale total can't appear.
- **Redirects and failures:** the browser follows redirects and reloads on an expired session. A failed input check on an in-place request returns a 422 fragment instead of a full page, and removing an already-removed item counts as done.
- **Keyboard and screen readers:** focus stays on the new button or the next Remove button, and a polite live region announces adds and removals.
- **Navbar count:** the cart link's name includes the count for screen readers.

That brings the suite to 94 tests.

**Deferred minors:**
- the float step in the poisha conversion
- the price conversion repeated in the view
- an unused category lookup
- reserved items worded as "no longer available"
- non-focusable sold and reserved labels
- a few extra refusal and concurrency tests
- the no-JavaScript refusal message appearing in the hero

**Next:** I will test F6, then the project moves to a new GitHub repository.

---

## 14. Calmer colours and a gradient navbar

**What:** the bright bottle-green, rani pink and cobalt were replaced with calmer colours. Marigold yellow stays as the accent. The navbar now has a gradient.

| Token | Before | After |
|---|---|---|
| `field` (hero and closing band) | bottle green `#0b6e4f` | graphite `#24272c` |
| `rani` (primary buttons, ornament) | `#d3105a` | muted rose `#b9475f` (hover `#963a4e`) |
| `cobalt` (links, focus) | `#1a3fa0` | slate blue `#3b5a8f` |
| `tin` (page ground) | green-grey `#edf0ec` | warm off-white `#f6f5f1` |
| `marigold` | `#f7c531` | unchanged |

**Why:** I found the green "too funky" and wanted a simpler look. A palette generator suggested "bottle ink and yellow" (off-white ground, yellow accent) for a shop. The token values follow that idea.

**Files:**
- `resources/css/app.css` (tokens, daisyUI theme, hood gradient, tab, ornament data-URIs)
- `resources/views/layouts/site.blade.php` and `guest.blade.php` (shoulder SVG colours, `theme-color`)
- `resources/views/components/wordmark.blade.php` (logo colours)
- `database/seeders/DemoSeeder.php` (listing picture colours; Electronics now uses a sand ground so it stands out on the graphite hero)
- `DESIGN.md` and `docs/DESIGN.md`

**How it works (MVC):** view layer only. Almost every colour is a CSS variable in `@theme`, so changing one value recolours every page. Colours hard-coded inside SVGs (the logo, tab shoulders, ornament tiles) had to be changed by hand.

**Navbar gradient:** `.hood` stacks two backgrounds: a vertical graphite-to-ink `linear-gradient`, and a faint marigold `radial-gradient` glow in the top-right corner. The bottom edge stays pure ink, so the dipped logo tab and its curved shoulders still join without a seam. The tab body (`.hood-tab::before`) is now transparent inside the bar and ink only below it, so the gradient shows behind the logo.

**Commands:** `npm run build`, `php artisan test` (94 passing), `vendor/bin/pint --test`.

**Problems:**
- **Interrupted live-mode script.** An interrupted design-preview tool had left a `<script src="localhost:8400/live.js">` tag in both layouts. The layouts were restored from git.
- **Demo pictures kept the old green.** They are SVG files saved in `storage/` when the database is seeded. They were recoloured in place, so no database reset was needed. The seeder now uses the new colours too.

**Dark mode (decision):** not now. The design is built on ink outlines and ink shadows (borders, sign-paint headings, the tab). A dark mode would need every ink use split into "outline" and "text" tokens, and every page checked twice. It is also not in the SRS. Revisit after Sprint 4 if there is time.

**Concepts to review:** CSS custom properties (design tokens); layered backgrounds (`radial-gradient` over `linear-gradient`); colour contrast (WCAG AA 4.5:1 for text; muted rose with white text is about 5:1).

**Follow-up (review pass):** on short pages like the cart, the footer stopped halfway up the screen. `<body>` is now a flex column and `<main>` grows (`flex-1`), so the footer sits at the bottom. The flash message box got `w-full`, because in a flex column `mx-auto` would otherwise shrink it to its text. A suspected faded "Reserved" tape on the login panel was only a screenshot taken mid-animation; it is fine.

**Falling cap (hover):** hovering the logo now makes the cap tip off its corner and fall, bouncing to rest below the plate. It uses CSS transitions rather than a keyframe animation, so leaving the logo makes it hop back on smoothly instead of snapping. The bounce is the `linear()` easing function; browsers without it use the plain transition. Two fixes were needed:
- The load-in animation used `fill-mode: both`, which keeps its last frame and overrides the hover position. It now uses `backwards`.
- The tab's left shoulder was painted over the fallen cap: `view-transition-name` gives the logo its own stacking context, so the cap's `z-index` could not escape it. The logo itself now gets `z-index: 1` inside the tab.

---

## 15. F7 Checkout (my Sprint 2 feature)

**Date / commits:** 2026-11-20, branch `amrakib`. Design: `docs/design/f7-checkout.md`. Implements **F7** (SRS FR-7) on top of the F6 cart.

**What was built**
- **Review page and "Pay":** the buyer reviews the selected cart items and clicks Pay. The server re-checks every item, reserves them for 15 minutes, creates one payment and one order per seller, then sends the buyer to the gateway.
- **Payment callbacks:** the gateway sends the buyer back to success, fail or cancel URLs. A paid payment places the orders and sells the items. A failed or cancelled one frees the items.
- **Scheduled release:** the command `checkout:release-expired` runs every minute and frees holds that were never paid.
- **Gateway switch:** `PAYMENT_GATEWAY=fake` uses a built-in test page with Pay, Fail and Cancel buttons. `PAYMENT_GATEWAY=sslcommerz` uses the SSLCommerz sandbox. An unknown value throws, so a typo cannot silently pick one.

**Why it is built this way**
- **Prices are checked twice.** `CheckoutService::start(User, array $listingIds, int $expectedTotal)` refuses if a price changed since the review page, so the buyer never pays an amount they did not see.
- **One lock, in a fixed order.** All listings are locked in a single `Listing::lockForCheckout()` call (`SELECT ... FOR UPDATE`, sorted by id) before anything is written. Two buyers racing for the same item queue up, and the second one sees it reserved. The fixed order prevents deadlocks.
- **Callbacks are stateless.** The gateway's redirect is a cross-site POST, and browsers drop `SameSite=Lax` session cookies on those. So the callback routes use no session, cookies or CSRF, and find the payment by its `tran_id` instead of by "who is logged in".
- **Never trust the redirect alone.** A success counts only after the gateway's validation call confirms the status, the `tran_id`, the amount and the currency.
- **Idempotent callbacks.** The gateway may call twice, and the buyer may refresh. The payment row is locked with `lockForUpdate()` and its status is checked first, so the second call does nothing.
- **A gateway error never loses a real payment.** If validation fails because the gateway is down, the payment stays `initiated` and can be settled later.
- **Late payments.** If the money arrives after the hold expired and all items are still free, NEW orders are created. Cancelled orders are never revived (the F8 status rule). If any item was taken meanwhile, the payment is recorded as refund due.

**How a click flows through MVC**
1. `GET /checkout` (`CheckoutController@create`) shows the review page from `CartService::summary()`.
2. `POST /checkout` is checked by a Form Request, then `CheckoutService::start()` runs inside `DB::transaction()`: expire old holds, lock listings, validate, reserve, create `Payment`, `Order`s and `OrderItem`s.
3. The controller asks the **gateway interface** (`PaymentGateway`) for a redirect URL and sends the buyer there.
4. The gateway calls the callback route (`PaymentCallbackController`), which hands the payload to `CheckoutService` to verify and finish or release.
5. Every order status change goes through `Order::transitionTo()`.
6. Views only display data: the review page, the fake gateway page and the result page.

**The gateway interface:** `PaymentGateway` declares `start(Payment, User): string` (returns the gateway URL to send the buyer to) and `validate(string $valId): array`. `FakeGateway` and `SslcommerzGateway` both implement it, and a service-provider binding picks one from `PAYMENT_GATEWAY`. Tests use the fake and `Http::fake()`, so they never contact SSLCommerz.

**The scheduler:** `routes/console.php` defines `checkout:release-expired` and schedules it `->everyMinute()->withoutOverlapping()`. `withoutOverlapping()` skips a run if the previous one is still going. In production a server cron runs `php artisan schedule:run` every minute. For demos, run `php artisan schedule:work` in a second terminal. `releaseExpired()` only touches `initiated` checkout payments, so rental and service payments are left alone, and it returns how many it really changed.

**Files**
- `app/Services/CheckoutService.php`: start, cancel, `releaseExpired()`. `PaymentCallbackService.php`: verify and settle callbacks.
- `app/Services/Payments/*`: the gateway interface and its two drivers.
- `app/Exceptions/CheckoutRefusal.php`: refusal messages.
- `app/Http/Controllers/CheckoutController.php`, `PaymentCallbackController.php`, and the fake gateway page controller.
- `resources/views/checkout/*`: review, result and fake gateway pages.
- `routes/web.php`, `routes/console.php`, `config/campustrade.php`, `.env.example`.
- Tests in `tests/Feature/Checkout/`.

**Commands:** `php artisan test --filter=Checkout`, `php artisan checkout:release-expired`, `php artisan schedule:work`, `php artisan test`, `vendor/bin/pint`.

**Problems and fixes (from review)**
- **Changed prices:** the first version trusted the review page. It now compares an expected total.
- **Deadlock risk:** locks were taken per item. They are now taken once in id order.
- **Lost payments:** a gateway error during validation used to fail the payment. It now leaves it `initiated`.
- **Revived orders:** a late payment first re-opened cancelled orders. It now creates new ones.
- **Cookies on callbacks:** the session did not survive the cross-site return, so the callbacks became stateless.

**Concepts to review:** row locks and lock ordering; idempotency; SameSite cookies and CSRF exemptions; interfaces and service-container bindings; the Laravel scheduler (`schedule:run` vs `schedule:work`); `Http::fake()`; `travel()` for time in tests.

---

## 16. Code audit fixes

**What and why:** I audited the whole repository and fixed the five most important findings.

1. **University-only sign-up.** The allowed domains were in the config but never checked, so a Gmail address could register.
   - `User::hasUniversityEmail()` checks the email's domain against `campustrade.allowed_email_domains`, and `User::universityEmailRule()` uses it for sign-up and for profile email changes. Without the profile check, someone could switch to Gmail after joining.
   - The list now covers 14 Bangladeshi universities. An entry like `*.uiu.ac.bd` allows `uiu.ac.bd` and any subdomain, such as `bscse.uiu.ac.bd`. Entries without `*.` must match exactly, so `x.northsouth.edu` and `evilnorthsouth.edu` are refused.
   - The list can be changed through `CAMPUSTRADE_EMAIL_DOMAINS` in `.env`. `.env.example` has the full list.
2. **Deleting an account after buying.** Payments and orders keep their user (`restrictOnDelete`), so the delete failed with an error page after the student had already been logged out.
   - Now the database error (SQLSTATE 23503, a foreign-key violation) becomes a message under the password field ("This account has payments or orders, so it can't be deleted."), and the student is logged back in.
   - The delete runs in its own transaction so PostgreSQL can roll it back cleanly.
   - Logging out must happen before the delete. Logging out saves the user (it refreshes the "remember me" token), which would re-create a deleted row.
3. **One money helper.** Turning a price like `"1800.50"` into poisha (`180050`) was written in five places. Now there is one: `CartSummary::poisha()`, used by the cart, checkout and payment callbacks, and by the cart page through `CartSummary::moneyFromDecimal()`.
4. **Deadlock risk when releasing holds.** `CheckoutService::cancel()` now locks the items in id order (`Listing::lockForCheckout`) before putting them back on sale, like checkout does. Two transactions can no longer wait on each other.
5. **Tests.**
   - Allowed and refused emails: a listed domain, a second domain, a subdomain where allowed, the base domain of a subdomain rule, Gmail, a subdomain where not allowed, and a lookalike domain.
   - Profile email change to Gmail is refused.
   - An account with a payment is kept, and the student is told why.

**A flaky test, fixed:** "filters listings by keyword and category" failed now and then. The landing hero shows the newest sale listing; when the "Desk lamp" was created a second after the textbook, it appeared in the hero and the "don't see Desk lamp" check failed. The test now makes the lamp a day older.

**Files:** `app/Models/User.php`, `config/campustrade.php`, `.env.example`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `app/Http/Requests/ProfileUpdateRequest.php`, `app/Http/Controllers/ProfileController.php`, `app/Services/{CartSummary,CartService,CheckoutService,PaymentCallbackService}.php`, `resources/views/cart/partials/board.blade.php`, and tests in `tests/Feature/{Auth/RegistrationTest,ProfileTest,LandingPageTest}.php`.

**Commands:** `php artisan test` (169 passed), `vendor/bin/pint`.

**Concepts to review:** custom validation rules (closures); foreign-key actions (`restrictOnDelete`, `cascadeOnDelete`); SQLSTATE codes; savepoints (a transaction inside a transaction); why time-based ordering makes tests flaky.

---

## 17. F8 Order History and Tracking (my Sprint 2 feature)

**What:** buyers and sellers can see their orders and move them through Placed → Confirmed → Handed over → Completed, or Cancelled. Each change shows on a timeline with its date, time and who made it.
- **My Orders** (`/orders`) has **Buying** and **Selling** tabs.
- **Each order's page** shows the items, the total, a status badge, the buttons I'm allowed to use, and the history timeline.
- **Who can do what** (rule A, my choice):
  - the seller confirms, marks it handed over, and may cancel before handover;
  - the buyer may cancel only before the seller confirms, and confirms receipt after handover;
  - a scheduled command completes the order automatically 24 hours after handover.
- **Cancelling** puts the items back on sale and shows "Refund due". An optional reason is saved as the note.

**Why:** SRS FR-8 and the F8 acceptance criteria: "Invalid status changes are rejected; every change is time-stamped."

**How it flows (MVC):**
- **Route:** `POST /orders/{number}/confirm` (also `hand-over`, `cancel`, `complete`).
- **Controller:** `OrderActionController` checks I'm the buyer or seller (`OrderPolicy::view`), then calls `OrderService`.
- **Service:** `OrderService` locks the order row (`SELECT … FOR UPDATE`) and asks the policy again *on the locked row*. Then it calls `Order::transitionTo()`, which refuses invalid moves and writes the history row.
- **Back to the page:** redirect with a message.
- **Views:** `orders/index` and `orders/show` only display data. The `<x-order-status>` badge picks a colour per status.

**Why the policy is checked twice:** the page can be stale. If the seller confirms while the buyer has the page open, the buyer's Cancel arrives later. "Confirmed → cancelled" is a valid move in general (the seller may do it), so `transitionTo` alone would allow it. Checking "is the *buyer* allowed now?" on the locked row refuses it with "This order changed while you were looking at it." A double click gets the same friendly message instead of an error page.

**For teammates:** every status change fires `OrderStatusChanged`, only after the transaction commits (`ShouldDispatchAfterCommit`). Jami can listen to it for notifications (F17) and to credit the seller's wallet when an order completes (F20), without editing my code.

**"Mark handed over"** is a plain button for now. F10 (my Sprint 4 feature) will replace it with the buyer's one-time code.

**Files:**
- `app/Services/OrderService.php`, `app/Policies/OrderPolicy.php`, `app/Events/OrderStatusChanged.php`, `app/Exceptions/OrderChanged.php`
- `app/Http/Controllers/{OrderController,OrderActionController}.php`, `app/Http/Requests/CancelOrderRequest.php`
- `resources/views/orders/{index,show}.blade.php`, `resources/views/components/order-status.blade.php`
- `routes/web.php`, `routes/console.php` (`orders:auto-complete`, every ten minutes), the navbar "Orders" link, and links from the checkout result page
- Tests: `tests/Feature/Orders/{OrderPolicyTest,OrderServiceTest,OrderHttpTest,AutoCompleteTest}.php`, plus the `orderBetween()` helper in `tests/Pest.php`

**Commands:** `php artisan test --filter=Order`, `php artisan orders:auto-complete`, `php artisan schedule:work` (runs it every ten minutes).

**Problems:**
- **The factory's payment belonged to someone else.** `OrderFactory` makes a paid payment for a random user, so the refund and result-page tests needed the buyer's own payment. The `orderBetween()` helper builds a consistent order.
- **Actions behind `can:` middleware gave a 403 on double clicks.** The routes now only check "buyer or seller", and the service decides whether the action is still allowed.

**Concepts to review:** policies and `Gate::forUser()`; row locks and stale reads; events and listeners; `ShouldDispatchAfterCommit`; Laravel's scheduler (`everyTenMinutes`, `withoutOverlapping`); test helpers in `tests/Pest.php`.

---

## 18. Each student's campus (database)

**What:** every user now has a `campus` code, such as `bracu` or `nsu`, worked out from their university email. There is no dropdown at sign-up.

**Why:**
- So listings can later be shown per campus. That board filter is Arnab's F2; I only did the database part, which is mine (project setup, migrations and seed data, now recorded under my name in the SRS).
- Working it out from the email can't be faked, adds no field to fill in, and keeps university names off public pages (our rule).

**How:**
- `config/campustrade.php` → `campus_domains` maps each email domain to a code. Both DIU domains map to `diu`; `*.uiu.ac.bd` covers UIU's subdomains. `CAMPUSTRADE_EMAIL_DOMAINS` in `.env` can override it as `domain=code` pairs.
- `User::campusForEmail()` finds the code. `hasUniversityEmail()` (the sign-up check) now reuses it.
- A model `saving` event on `User` keeps `campus` in step with `email`: it is set at sign-up, updated when the email changes on the profile page, and can't be set by hand to a different campus.
- New migration `2026_11_22_100000_add_campus_to_users_table` adds the column with an index, and fills it for existing users. I added a new migration rather than editing the shared one. The admin account has no campus, which is correct.

**Files:** `config/campustrade.php`, `app/Models/User.php`, the new migration, `.env.example`, `docs/ERD.md`, `CONTRIBUTING.md`, `tests/Feature/CampusTest.php`.

**Commands:** `php artisan migrate` (adds and fills the column), `php artisan test`.

**Concepts to review:** model events (`saving`, `isDirty`); adding a column with a new migration and back-filling data; indexes; deriving data instead of asking for it.

---

## 19. Sample items in the landing page demos

**What:** the landing page's demos now use made-up sample items instead of real students' listings:
- the hero's "how a sale stays safe" card (Available → Reserved → Code → Done);
- the Buy, Rent and Book examples.

**Why:**
- **Unfair:** the hero showed whichever sale listing was posted last, and the rent and service examples showed the most-booked ones, so one seller got free front-page promotion.
- **Misleading:** the demo painted a real person's item as "Reserved" with a countdown when nobody was buying it.

The board below ("Fresh on campus") still lists everyone's real posts, newest first, which is fair.

**How:**
- `LandingController::sampleItem()` builds a `Listing` in memory and never saves it. It has a picture from `public/images/sample-calculator.svg` and a category and seller set as relations. The Rent and Book examples are small arrays with sample prices, booked days and slots.
- `ListingImage::url()` returns a path starting with `/` as-is, so a built-in picture works alongside uploaded ones.
- `<x-listing-plate>` only links the title to a listing page when the listing exists (`$listing->exists`); a sample has no page.
- The caption says "Example only: a sample item, not a real listing."

**Files:** `app/Http/Controllers/LandingController.php`, `app/Models/ListingImage.php`, `resources/views/components/listing-plate.blade.php`, `resources/views/landing.blade.php`, `public/images/sample-calculator.svg`, `tests/Feature/LandingPageTest.php`.

**Concepts to review:** unsaved models (`new Model`, `forceFill`, `setRelation`, `exists`); fairness in what a page promotes.

---

## 20. Wider layout on big screens, and the account avatar

**What:**
- On screens 1536px and wider, the navbar, board, hero, My listings and footer grow from 80rem to 90rem, and the board's cards get bigger gaps (`2xl:max-w-[90rem]`, `lg:gap-6`).
- The Dashboard link in the navbar is now just a round marigold avatar with my initial. A ring draws around it on hover or keyboard focus, and the gap between cart, avatar and Log out grew from 8px to 16px.
- Tests now always use the fake payment gateway.

**Why:**
- At 1920×1080 the page used only about 65% of the width.
- A text link with a badge in front ("S Dashboard") looked like a stray label next to the icon-only cart. An avatar is the pattern people already know for "my account", and it's quieter.
- After I set `PAYMENT_GATEWAY=sslcommerz` in `.env`, 11 payment callback tests failed because they picked up my local gateway. A test run must not depend on my `.env`.

**How:**
- The avatar link has `title="Dashboard"` (tooltip) and a hidden "Dashboard" label for screen readers. The letter itself is `aria-hidden`.
- The hover ring uses Tailwind's `ring-2` plus `ring-offset-2` in the navbar colour, so a thin dark gap separates the ring from the circle.
- I deleted the old glint CSS (`.pill-glint`), which nothing uses now, and simplified the underline selector to `a.nav-link::after`.
- `phpunit.xml` sets `<env name="PAYMENT_GATEWAY" value="fake"/>`.

**Files:** `resources/views/layouts/site.blade.php`, `resources/css/app.css`, `phpunit.xml`, plus the landing, board and My listings views for the width.

**Commands:** `npm run build`, `php artisan config:clear`, `php artisan test`.

**Concepts to review:** `phpunit.xml` `<env>` overriding `.env` in tests; accessible names for icon-only links (`sr-only`, `title`); Tailwind `ring` and `ring-offset`.

---

## 21. Demo students on three campuses

**What:** the six named demo students now come from three universities: Nusrat and Sadia from BRACU, Tanvir and Rafiq from NSU, Farhan and Mehjabin from IUB. The four random extra students stay on BRACU (the factory default). The README's demo account table lists them with their campus.

**Why:** every seeded student was `@g.bracu.ac.bd`, so they were all on the same campus. Arnab's F2 campus filter ("only my university's posts") would have shown the same board either way, so he couldn't test it.

**How:** each named student's full email is in the seeder, and `users.campus` is filled from the email automatically. The order of the students didn't change, so listings and orders are spread the same way as before. After seeding: 8 BRACU, 2 NSU and 2 IUB students, with 14, 5 and 5 listings.

**Files:** `database/seeders/DemoSeeder.php`, `README.md`.

**Commands:** `php artisan migrate:fresh --seed` (I checked it on the test database first, so my local demo data stayed).

---

## Glossary

- **MVC:** Model–View–Controller. Models hold data and rules, Views render HTML, Controllers connect a request to both.
- **Route:** a line in `routes/web.php` mapping a URL and HTTP method to a controller.
- **Controller:** a class handling a request; should stay thin.
- **Form Request:** a class that validates and authorizes input before the controller runs.
- **Policy:** a class answering "may this user do this to this record?"
- **Service class:** a plain class holding multi-step business logic (e.g. checkout).
- **Eloquent / Model:** Laravel's ORM; one class per table, with relationships.
- **Migration:** a PHP file that creates or changes tables; `up()` applies, `down()` reverts.
- **Factory:** generates fake model data for tests and seeding.
- **Seeder:** fills the database with starting or demo data.
- **Scope:** a reusable query piece on a model, e.g. `Listing::active()`.
- **Eager loading (`with`):** loading related rows in one extra query instead of one per row (avoids N+1).
- **Mass assignment / `$fillable`:** which columns `create([...])` may set; protects `role` and similar fields.
- **Cast:** converts a column to a PHP type, e.g. a string to an enum or a date.
- **Enum (PHP):** a fixed set of named values, e.g. `OrderStatus::Placed`.
- **Morph map / polymorphic relation:** one column pair (`*_type`, `*_id`) pointing at different tables.
- **Blade component:** reusable view piece, used as `<x-name>`; props via `@props`.
- **Alpine.js:** small JavaScript library for interactivity written in HTML attributes (`x-data`, `x-show`).
- **Vite:** builds CSS and JS into `public/build`.
- **Pest:** the testing framework; `php artisan test` runs it.
- **RefreshDatabase:** wraps each test in a transaction that is rolled back.
- **Transaction:** a group of queries that all succeed or all fail (`DB::transaction`).
- **Row lock (`SELECT ... FOR UPDATE`):** stops other transactions changing a row until you commit.
- **Deadlock:** two transactions each waiting for the other's lock; avoided by locking in a fixed order.
- **CHECK constraint:** a rule the database enforces on every row (e.g. `balance >= 0`).
- **Exclusion constraint / GiST / `btree_gist`:** PostgreSQL feature rejecting rows whose values overlap, e.g. two rental date ranges.
- **daterange:** PostgreSQL type for a range of dates; `'[]'` means both ends included.
- **Partial unique index:** uniqueness only for rows matching a condition (e.g. not cancelled).
- **Generated column:** a column PostgreSQL computes from other columns.
- **tsvector / full-text search:** PostgreSQL's indexed word search, used by `Listing::search()`.
- **Trigger:** a database function that runs automatically on insert, update or delete.
- **SQLSTATE 23P01:** the PostgreSQL error code for an exclusion-constraint violation.

**Navbar alignment and account link:** the links looked too low because they were centred in the whole 64px bar, which includes the 7px painted rule at the bottom. Each right-hand group now has a 7px bottom margin, so it centres in the dark band you actually see; the logo tab is untouched. The Dashboard link changed from a big white button to a dark outlined pill with a marigold circle showing the account holder's initial, matching the other links' height.

**Hover polish:** painted buttons now lift 1.5px instead of 3px (chips 1px), with a smaller shadow. The Dashboard pill got the same glint sweep as the Search button (`.pill-glint`, a white sheen on `::after`). "Go to your dashboard" got the painted-link hover; because the text is marigold, its fill is white enamel instead (`.link-paint-plate`).

**Press and icon motion (inspired by a soft "neumorphic" button GIF I shared):** the soft grey look itself wasn't copied: its low-contrast edges make buttons hard to see, and it clashes with the outlined enamel style. Its motion was borrowed instead:
- **Press:** a pressed button now sinks into the page with an inset shadow and keeps its colour, instead of flipping to black.
- **Add to cart:** the button has a + icon. When the item is added, marigold paint sweeps across the rose "In cart" button from left to right over 0.85 s (an animated `background-size`, so it colours gradually instead of snapping) while the text darkens and the check turns into place. `swapFragments` adds `is-swapped` to each freshly swapped element, so this plays only after a real add, not on every page load.
- **Remove:** the × spins a quarter turn as it turns red on hover.
- **Navbar cart icon:** turns marigold on hover.

## 22. Cart items open their listing

**What:** clicking anywhere on a cart row (the picture, the title or the empty space) opens that item's listing page. On hover the title turns the same darker gold as order items. The Remove button still works on its own.

**Why:** in the cart you could only see the title and price. To check the photos or the description again you had to find the post on the board.

**How:**
- The title is a link whose `::after` covers the whole row (`after:absolute after:inset-0`, with the row as `relative`). This is the same "stretched link" trick the board cards use.
- The price and Remove column is `relative z-10`, so it sits above the link and Remove stays clickable.
- `@can('view', $listing)` only links listings that still have a public page. Withdrawn or expired listings give other students a 404, so their title stays plain text.

**Files:** `resources/views/cart/partials/board.blade.php`, `tests/Feature/Cart/CartUiTest.php`.

**Concepts to review:** stretched links; `@can` in Blade with a Policy; stacking with `z-index`.

---

## 23. F21 Listing Questions (public Q&A), an additional feature

**What:** under each listing there is now a "Questions about this item" section:
- Signed-in students can ask a question. Only the seller answers, once, and can edit the answer later.
- The asker or the seller can delete a question.
- Guests can read the Q&A but get "Log in to ask the seller".
- Once a listing is no longer on sale, it says "This listing is closed to new questions." Old Q&A stays visible.

**Why:** buyers keep asking the same things ("Is the charger included?"). In F16's private chat the seller would answer the same question in every conversation and no one else would see it. A public Q&A answers it once, for everyone. I chose Q&A over open comments because only the seller replies: it fits a marketplace, it doesn't overlap with private chat, and there's much less to moderate. It's my own added feature (F21). Reporting questions stays in Jami's F19. I registered `ListingQuestion` in the morph map (`listing_question` in `AppServiceProvider`), so his `reports` table can point at a question without a schema change.

**How it flows through MVC:**
- **Model:** `ListingQuestion`, in the `listing_questions` table, stores the question and its answer on the same row, so a question can never have two answers. A CHECK constraint makes sure `answer` and `answered_at` are set together.
- **Policy:** `ListingQuestionPolicy` holds every rule:
  - ask: only on an `active` listing, and not the seller, an admin or a suspended user;
  - answer: only the seller, and not while suspended;
  - delete: the asker or the seller.
- **Controller:** `ListingQuestionController` validates with `AskQuestionRequest` (3–500 characters) or `AnswerQuestionRequest` (up to 1000). It checks the policy with `Gate::authorize`, saves, and redirects back to `#questions` with a message. Asking is limited to 10 questions a minute (`throttle:10,1`).
- **View:** `<x-listing-questions>` is a Blade component whose class loads the questions. That way Arnab's `ListingController` stays untouched, and his listing page only got one line. `@can` decides which forms each viewer sees. Everything is printed with `{{ }}`, so typed HTML shows as text.

**Files:**
- **Data:** the migration `2026_11_28_100000_create_listing_questions_table.php`, `app/Models/ListingQuestion.php`, `database/factories/ListingQuestionFactory.php`, plus the `questions()` relations on `Listing` and `User`.
- **Logic:** `app/Policies/ListingQuestionPolicy.php`, `app/Http/Controllers/ListingQuestionController.php`, `app/Http/Requests/AskQuestionRequest.php`, `app/Http/Requests/AnswerQuestionRequest.php`, `routes/web.php`.
- **Display:** `app/View/Components/ListingQuestions.php`, `resources/views/components/listing-questions.blade.php`, and one line in `resources/views/listings/show.blade.php`.
- **Tests:** `tests/Feature/Questions/` (30 tests).
- **Seed and docs:** six seeded questions in `DemoSeeder`; `docs/SRS.md` (F21, FR-21, acceptance, sprint table), `docs/ERD.md`, `docs/class-diagram.md` and its re-rendered Figure 1, `CONTRIBUTING.md`, `docs/design/f21-listing-questions.md`.

**Commands:** `php artisan migrate`, `php artisan test`, `npm run build`, and `php artisan migrate:fresh --seed` to see the demo questions.

**Problems:**
- In a test, `tap($user)->forceFill(...)->save()` returned `true` instead of the user. The fix was `tap($user, fn ($u) => ...)`.
- A validation error on one answer box would have shown under every question. Each answer form now sends a hidden `answering` id, so the error appears only under the question being answered.

**Concepts to review:**
- Policies with extra arguments (`Gate::authorize('ask', [ListingQuestion::class, $listing])`) and `@can` in Blade.
- Blade component classes.
- Rate limiting with the `throttle` middleware.
- CHECK constraints.
- Why escaping output (`{{ }}`) prevents XSS.

---

## 24. Board filter bar restyled (Arnab's F2 controls)

**What:** the board's filter bar now looks like the hero search bar:
- one plate holding tin controls, with no white boxes inside it;
- price is a single pill, "Price Tk [Min] – [Max]", with an arrow button at the end that applies it;
- Condition and Sort use the same painted dropdown as the hero's category picker (ink highlight, marigold text, a tick on the chosen option) instead of the browser's blue menu, and their labels sit inside the control;
- on a phone, the controls stack full width.

**Why:** the old bar had white bordered fields inside a bordered plate (boxes inside boxes), tiny grey labels, a lonely Apply button, and native menus that clashed with the rest of the site. The taste and impeccable checklists both point to one control style across the page and no more than two boxes deep.

**How:**
- The category picker became a general `<x-paint-select>` component (name, id, label, prefix, options, value). `<x-category-select>` is now a thin wrapper around it.
- The Alpine data was renamed from `categorySelect` to `paintSelect`, and it finds options by `role=option` instead of category-specific ids.
- Picking an option submits the surrounding form, so Condition and Sort still apply at once.
- The behaviour is unchanged: same field names, same URLs, same validation. Arnab's tests pass untouched.

**Files:** `resources/views/components/paint-select.blade.php` (new), `resources/views/components/category-select.blade.php`, `resources/js/app.js`, `resources/views/partials/landing-fresh.blade.php`.

**Concepts to review:** reusable Blade components with props, `$attributes` pass-through, and the ARIA listbox pattern (`aria-activedescendant`, `role=option`).

---

**Follow-up (slider):** the bar was still too big, and the price part didn't make clear where to click. Changes:
- The controls are now 40px tall with smaller text (`<x-paint-select compact>`).
- **Price is a two-handle slider**, like big shopping sites use, plus "Tk" boxes you can type in. The slider runs from 0 to `Listing::priceCeiling()`: the highest price on sale, rounded up to the next 500, and at least 1000 (tested in `tests/Feature/Search/PriceRangeTest.php`).
- The handles stop at each other, so they can't cross.
- An empty box means "no limit", so a full-range price never appears in the URL.
- Dragging only changes the numbers. The black arrow applies them, and so does Enter in a box.
- The arrow no longer jumps on hover; it starts white and turns marigold.
- The slider is two native `<input type="range">` laid over one track, so the keyboard and screen readers work out of the box. The CSS draws the ink fill between the handles from `--lo` and `--hi`.

**Follow-up (tighter bar):**
- The bar is shorter (controls 36px, bar 52px) with rounder corners (the bar 1.25rem, the controls 0.75rem).
- The black arrow box is rounded, and its arrow is thicker (`stroke-width="2.75"`; `<x-icon>` lets a passed attribute win).
- Sort sits at the right end. For guests, who get no campus toggle, the bar now ends in a control instead of empty space.
- "Join free" in the navbar no longer lifts on hover (`hover:!translate-none`).
- I decided against a gradient background. The taste skill keeps gradients and other background effects for tech products. A marketplace gets flat colour and patterns, and our "Rickshaw Enamel" design system is flat painted enamel whose decoration is the painted border frame.

**Follow-up (arrow fill):** on hover the black arrow box fills with marigold from the centre outward. The fill is a `::before` layer in the box's own rounded-square shape, scaling from 0 to 1 over 350ms. It fills the whole box. I tried leaving a 3px black outline but preferred it without. The rounded edges would otherwise show a thin dark rim, where the browser blends the two edges, so the box's own background turns marigold once the fill has grown (a 300ms-delayed `background-color` transition on hover, none on the way back). My first try, a 700ms circle, felt slow and looked round. The arrow turns ink on the yellow so it stays readable. Keyboard focus does the same, and with reduced motion it switches straight to yellow.

**Follow-up (campus toggle):** the "All campuses / Your campus" toggle now slides. It was already loading the board in place, but the server's new HTML replaced the toggle too, so the black pill just jumped. Now:
- The pill is its own element, absolutely placed under two equal-width options (`grid-cols-2`).
- Clicking moves it straight away with Alpine (`mine`, `translate-x-full`, 300ms ease-out), and the board then swaps in behind it.
- The server renders the pill already in the right place, so the swapped-in HTML matches and nothing flickers.
- I used Alpine's object form of `:class` (`{ 'text-marigold': ... }`) because it also removes the colour classes the server rendered; the string form only adds.

**Follow-up (one sliding toggle):** the sliding pill is now a component, `<x-slide-toggle label :options>`, used for both "Show 8 / 16 / 24" and the campus toggle.
- The options sit in equal-width columns, and the black pill moves with `translate: i * 100%`.
- Clicking moves it at once (Alpine `i`); the board then loads in behind it.
- The campus toggle moved up from the filter bar to sit beside "Show", so all the board's view settings are together. The filter bar now holds just price, condition and sort.

**Follow-up (arrow fill timing):** the fill seemed to stop just short of the edges, with a black rim, then snap full. The `ease-out-expo` curve covers most of the box quickly and then crawls through the last few percent. The fill now grows to 1.15× (the box clips it), so it reaches the edges in about 60–80ms, and the box background flips to marigold at 140ms, right behind it.

**Follow-up (phone Filters button):** on phones the filter bar stacked into four rows, about 250px, before the first listing. It now folds behind a "Filters" button:
- The button shows how many filters are on (price counts once).
- It opens the bar in place, with no popup.
- The open/closed state lives in an Alpine store (`$store.boardFilters`), so the bar stays open while the board reloads after each change.
- A rejected price opens it automatically, so the error isn't hidden.
- On tablets and desktops the bar is always shown, and the button is hidden (`sm:hidden`, `max-sm:hidden`).
- Lesson: an element that uses `$store` or `@click` still needs its own `x-data`, or Alpine ignores it.

I kept the bar below the category chips on purpose. The page reads broad to narrow (count and view settings, then category, then fine filters, then listings), and the board is an "Operate" surface where controls people already know should stay visible.

**Follow-up (phone polish, checked at 440×956):**
- The heading row now reads "13 listings · Clear" on the left with "Show 8 16 24" on the right, and the campus toggle full width underneath (CSS `order` and `w-full`, phones only).
- The category chips' sideways scrollbar is hidden on phones, where you swipe the row anyway; it was running into the Filters button.
- The single column of cards has 32px of space on each side instead of 16px, so the cards no longer fill the whole screen.

## 25. Phone menu fixed

**What and why:** on phones the menu button was a white box on the dark navbar, and tapping it opened an empty-looking white panel. The items were there, but in white text: the navbar (`.hood`) sets `color: #fff` for its dark band, and the menu panel inside the header inherited it. The panel also opened inside the header, so it pushed the page down and broke the navbar's painted bottom edge.

**Fix (`resources/views/layouts/site.blade.php`):**
- The panel has `text-ink` and drops over the page (`absolute inset-x-0 top-full`, with a shadow, and scrolls if it's taller than the screen). The navbar keeps its shape and the page doesn't move.
- Tapping outside closes it (`@click.outside` on the header); Escape already did.
- The button is now a plain icon, like the cart beside it (`pill pill-dark`, a 24px icon), and turns marigold while the menu is open or hovered.

Checked at 440×956 as a student and as a guest.

**Follow-up (phone menu and filters, round 2):**
- **Menu over the logo tab:** the panel sits one layer under the header's children (`-z-10` inside the sticky header). The logo tab and its painted shoulders now hang over the menu's top edge instead of being cut off.
- **Menu items:** separated by dashed lines (`divide-y-2 divide-dashed`) and a little taller.
- **Menu button:** the ☰ is three bars that fold into an ✕ and back (the top and bottom bars move 5px and rotate ±45°, the middle one fades), instead of swapping two icons.
- **Filters panel on phones:** it unrolls from the top. Its row grows from `0fr` to `1fr` (a CSS grid trick that animates to the content's natural height), about 150ms.
  - It clips only while moving (`settled`, set on `transitionend`), so the Condition and Sort lists can open past its edge.
  - Its transition is switched on one frame after it appears (`ready`), so it doesn't re-animate every time the board reloads.
  - Tablets and desktops are unaffected (`sm:!grid-rows-[1fr]`).
- **Price boxes:** typed and placeholder prices use proportional figures, so "11,000" no longer spreads out the way tabular digits do.
- **LAN testing:** `php artisan serve --host=0.0.0.0 --port=8000 --no-reload`, then open `http://<PC's IP>:8000` on the phone (same Wi-Fi).

**Follow-up (phones, round 3):**
- **Clipped count badges on My listings:** in a sideways-scrolling row, flex items shrink to fit, and chips hide their overflow, so the badges were cut off. `.chip` now has `flex-shrink: 0`, which fixes every chip row. The My listings tab row also hides its scrollbar on phones.
- **Posts appearing late:** the scroll reveal waited until 15% of the whole card list was on screen. With no filter, 8 cards in one tall phone column make that about 600px of scrolling. Shorter filtered lists showed sooner, which is why only the unfiltered board seemed slow. The threshold is now 0, so a list starts its fade as soon as its top edge is in view (measured: 9ms).
- **My listings cards on phones:** the same spacing as the board (`gap-5 px-4`, 32px each side).
- **Smaller controls on phones:** chips are 32px tall at 13px text, the sliding toggles 28px at 12px text, and the Filters button 32px.

**Follow-up (phone navbar):**
- The navbar is 56px tall on phones (`h-14 sm:h-16`). The logo tab, its dip and its curved shoulders are all positioned from the navbar's bottom edge, so they still line up.
- The menu is a card hanging under the navbar: 8px in from the screen edges, with rounded bottom corners (`rounded-b-[1.25rem]`, a border on three sides).
- The sliding toggles went back up to 32px on phones, matching the chips; 28px looked squeezed.
- The logo sits 7px lower on phones (`.hood-tab` `padding-top: 28px` below 40rem). With the shorter navbar, the graduation cap's tip was going off the top of the screen; now there's less space under the logo and the whole cap shows.
- The phone menu now unrolls more slowly: a 350ms `clip-path` wipe (500ms felt too slow) from the top, on a gentle ease-out (`cubic-bezier(0.33, 1, 0.68, 1)`). It rolls back up over 300ms when closed; before, it simply vanished. Both directions use Alpine `x-transition`. I deleted the old `.anim-drop` keyframe animation: its `both` fill held the last frame and overrode the closing transition.
- Board and My listings cards on phones went back to 16px of space on each side, the same as the hero's sample card, which is what I wanted them to match. The 20px gap between cards stays.

## 26. Login and register pages enter as one

**What and why:** on the login and register pages, things arrived at different times:
- The background doodles each had their own delay (0 to 1,080ms) on a 1.8s draw, so the last ones finished nearly 3s in.
- The dark "One account. Every trade." panel had no entrance and popped in instantly.
- The login card rose 120ms later.

Now one entrance: both panels rise together from the start (`m-rise`, 560ms), and every doodle draws at the same moment over 1.2s. The panel's stickers (tape, code, stamp) keep their short sequence inside that window. I deleted the per-doodle delay column from `campus-doodles.blade.php`, since nothing uses it any more.

Measured at 1920×918: at 200ms both panels are up and the doodles are drawn; by 500ms the stickers have landed and the page is still.

**Files:** `resources/views/components/campus-doodles.blade.php`, `resources/views/layouts/guest.blade.php`, `resources/css/app.css`.

**Follow-up (entrance skipping on load):** the entrance animations started as soon as the styles applied, but the browser was often still busy loading (fonts, scripts, the page-to-page crossfade from `@view-transition`). By the time it painted, the animations were half over, so they seemed to "skip". Now:
- Every animation is held on its first frame until the page is really on screen: `.js:not(.ready) :is(*, *::before, *::after) { animation-play-state: paused !important }`. All the entrances already start from their hidden pose, so nothing flashes.
- `partials/motion-ready.blade.php` (included in the head of both layouts, and replacing the old one-line `.js` script) adds `.ready` once the (preloaded) fonts are in and, when arriving through a view transition, that transition has started (the `pagereveal` event). It then waits two painted frames. It doesn't wait for the full page load: over Wi-Fi that could hold the page back for over a second.
- A 600ms safety timer means the page never waits long.

Measured: clicking through from the landing page, the login card fades in smoothly from 0. On a direct load, it now starts invisible and plays from the beginning.

## 27. Two MVC tidy-ups, and a quicker login entrance

**MVC fix 1: the Q&A section no longer queries the database itself.** `<x-listing-questions>` had a component class that loaded the questions; that's a view fetching data. Now:
- `ListingController::show` loads them along with the listing (`questions` with each `asker`, newest first). This is Arnab's controller, so I'm telling him about the change.
- `Listing::questions()` uses `->chaperone()`, so each loaded question gets this listing as its `listing` with no extra query; the policy checks need it.
- The component is a plain Blade view (`@props(['listing'])`), and I deleted `app/View/Components/ListingQuestions.php`.
- Test: the listing page's view data has the questions, their askers and their listing already loaded.

**MVC fix 2: the board's filter data comes from the Form Request.** `LandingSearchRequest` now provides:
- `activeFilterCount()`: the phone's Filters badge, with a price range counting once;
- `conditionOptions()` and `sortOptions()`: ready-made `[value, label]` lists for the pickers.

`LandingController` passes these to the view, and the Blade no longer counts or reshapes anything. Tests cover the count (none, a price range, three filters) and both option lists.

**Login entrance:**
- It now starts at the page's first painted frame. It no longer waits for the fonts, which are preloaded anyway.
- Clicking "Log in": the card is half visible about 0.3s after the click (it was 0.5s) and fully in by about 0.5s.
- The doodles draw over 2s on a gentler ease-out (`cubic-bezier(0.33, 1, 0.68, 1)`), so you can watch the lines draw instead of seeing them snap in.

**Phones:** the dark "One account. Every trade." panel stays hidden on phones, on purpose. On a small screen the person came to log in, and the panel would push the form below the fold.

**Follow-up (filters closed on every screen):** the filter bar now starts closed on desktop too and unrolls from the "Filters" button, as on phones.
- The button sits at the right end of the category chip row (one flex row: the chips scroll in their own `nav`, and the button is `shrink-0`), which saves a whole row on every screen size.
- The badge still counts the active filters.

**Follow-up (login order):** the panels rose in 0.56s while the doodles took 2s, so the boxes seemed to arrive first and everything else after. The doodles now draw over 1s on the same gentle curve, visibly drawn but finishing as the panels settle. At 0.35s the panels are up, the doodles are mid-draw and the stickers are landing, all together.
- The Filters button no longer darkens on hover (I removed `step-btn`), and the bar opens faster (200ms; measured fully open by about 80ms).
- "Join free" in the navbar and the phone menu: the text turns marigold on hover and focus, now that the button no longer lifts.

**Follow-up (the hold never worked, now fixed):** the rule meant to pause every animation until `.ready` was `.js:not(.ready) :is(*, *::before, *::after)`. Pseudo-elements aren't allowed inside `:is()`, so the browser silently dropped the whole rule, and every entrance had been starting at load. It's now three plain selectors (`*`, `*::before`, `*::after`), and I checked in the built CSS and on the page that everything holds at its first frame until `.ready`.

**Login entrance order (as I asked: doodles first, text with its box):**
- The doodles start drawing at once and take 700ms.
- Both panels rise 100ms later (`--d: 100ms`, 560ms), so all of it finishes together, around 0.7s.
- "One account. Every trade." no longer has its separate paint-wipe (`m-paint`). It comes in with the panel.
- The three stickers start with the panel (`animation-delay: 100ms` on that list) instead of one after another.

Lesson: when CSS "does nothing", check the built CSS for the rule. An invalid selector removes the whole rule without any error.

## 28. A richer rose, Join free on hover, doodle timing, and a cleanup

**The rose:** the brand colour (`--color-rani`) went from `#b9475f` to `#bb3f5a`, with hover `#963a4e` → `#9b344a`.
- The original read a little washed out. A deep crimson (`#b3243f`) read as plain red, and a deep rani pink (`#ae3260`) looked wrong too, so it settled between: the same 347° hue at 50% saturation instead of 45%.
- The taste skill doesn't pick a colour for a brand that already has one. Its rule is to keep the client's colour and only darken it if white text on it would fall below 4.5:1 or the colour below 3:1 on the backgrounds; it accepted `#bb3f5a` as it is.
- Lesson: the rose was muted on purpose, to sit calmly beside the bright marigold. Bolder versions fought it.
- I changed it wherever it was written out, not just the token:
  - the logo (`wordmark.blade.php`) and the navbar curve SVGs in both layouts;
  - the URL-encoded painted-frame border image in `app.css`;
  - the demo picture colours in `DemoSeeder`;
  - `DESIGN.md` and `docs/DESIGN.md`.
- I recoloured the already-generated demo pictures in `storage` in place.

**Join free (navbar):**
- On hover it switches straight to marigold with ink text: `.btn-paint.btn-fill-marigold:is(:hover, :focus-visible)`, with `transition: none`. Yellow text alone looked wrong, and an animated fill from the centre felt slower than the snap.
- It's 40px tall, matching "Log in", instead of the painted buttons' 44px; 36px was too short. The phone-menu copy stays full size for tapping.

**Login doodles:** with every doodle starting on the same frame and finishing in 0.7s, the first, heaviest frame swallowed the start, so they seemed to pop in. The per-doodle delays are back, at 40% of the original (0 to about 430ms), and each draws over 1.3s on a gentle ease-out. The first ones start before the panels.

**Cleanup (checked with a script for unused CSS classes, keyframes and icons):**
- I removed the old `.scroll-tape` progress bar and its `progress-fill` keyframes. The yellow tape along the navbar edge (`.hood-progress`) replaced it long ago.
- I removed four icons nothing draws: `menu` (replaced by the animated three-bar button), plus `clock`, `key` and `calendar`. They're easy to add back for F10 or F11.
- The Join free hover rule went from 15 lines to 5. The old version was built for the animated fill: a transition that `.btn-paint` overrode, so it never ran, and a duplicated `background-image`.

## 29. Sign-up fits the screen, hand cursor on every button, sliding Filters icon

**Sign-up without scrolling:** the card was 818px tall and started 112px down, so on a 1920×918 window its bottom was below the screen. Now:
- The password and confirm fields sit side by side on wider screens (they stack on phones).
- The form gap went from 20px to 16px.
- The auth page heading is 42px instead of 48px, so "Join CampusTrade" fits on one line (the login heading follows).
- There's less space above the card on large screens (`lg:py-6`).
- The card is now 663px tall: no scroll at 1920×918 or 1440×800. Very short laptop screens (around 657px tall) still scroll a little.

**Hand cursor:** Tailwind 4 resets buttons to the default arrow cursor, so any button without its own cursor rule (Filters, "Show" password, dropdown pickers) looked unclickable. One base rule now gives `button:not(:disabled)`, `[role="button"]` and `summary` the pointer.

**Filters icon:** the sliders icon now has full-length lines with filled knobs on top. On hover or focus of the button (`group`), the knobs slide 6px in opposite directions, like moving a real slider (`.slider-knob`, 320ms ease-out).

**Follow-up (filter bar pops instead of unrolling):** the unroll grew the bar from zero height, so halfway through you saw its top half with no bottom edge. It looked broken or invisible. Now the bar is shown with Alpine `x-show` plus `x-transition`: the whole box fades in, settles 6px and scales from 0.98 over 200ms, and fades back up over 150ms when closed. This was simpler too: the grid-rows wrapper, `settled` and `ready` are gone, because `x-show` never animates on first render and so doesn't replay when the board reloads. Nothing clips the dropdowns any more.

**Follow-up (smooth close):** with `x-show`, closing faded the bar in 150ms and then removed it, so the listings snapped up in one jump. The bar is now plain CSS (`.board-filters`, toggled by an `is-closed` class from the Alpine store):
- **Opening:** still the pop, via `@starting-style` (opacity, a 6px settle and a hair of scale), with the bar at full height straight away.
- **Closing:** it fades while its height, padding and border shrink to nothing over 280ms, so the listings glide up. `interpolate-size: allow-keywords` lets height animate from `auto`, and `transition-behavior: allow-discrete` keeps it displayed until the end. Browsers without `interpolate-size` just fade.
- **Reloads:** if the bar is already open when the board reloads, it gets `is-instant`, which skips the pop.

Problem: at first it stalled at 12px. My closed-state rules sat in `@layer components`, and the bar's utility classes (`p-1.5`, `flex`) beat any component rule, so its padding and display won. The rules are now unlayered, which outranks utilities. Measured: closing goes 52 → 0px (184 → 0 on phones) over about 0.3s while the first listing glides up.
- Phone cart badge: with the shorter phone navbar, the cart icon sits about 4px from the top of the screen, so the badge (8px above the icon) was cut off. The phone copy now sits 4px up and 6px right (`-top-1 -right-1.5`); desktop is unchanged. Measured: badge top at 0.5px.
- Phones: the Filters button sits on its own line below the category chips (the chips get the full width to scroll); tablets and desktop keep it at the end of the chip row.
- Cart badge: it used to sit 8px above the icon, which ran off the top of the screen. On phones it now sits on the icon's top edge (`top-0 -right-2`, top 4.5px). On desktop it keeps its original place, only 2px lower (`-top-1.5 -right-2`).
- The filter bar now has a gap below the Filters button: 12px on phones, plus 4px on larger screens where the chip row's padding adds the rest. The gap shrinks with the bar when it closes (`margin` is in the close transition), so the listings return to exactly where they were.

## 30. Phone menu as a drawer

**What and why:** the phone menu was revealed by a `clip-path` wipe from the top, so halfway through you saw the items with no bottom edge, which looked broken. A pop (fade and scale) doesn't suit such a tall panel. Now the menu is a drawer: the whole card, rounded bottom edge first, slides down from under the navbar (`translate-y` from `-100%` to `0`, 300ms ease-out; 250ms back up on close), so it's always drawn complete.

**How:**
- An outer frame sits just below the navbar (`top-full`, `overflow-hidden`), so the part of the card still tucked up is hidden and never paints over the navbar.
- The frame has `pointer-events: none`, with `auto` on the card, so taps in the empty space beside or below the card reach the page, and a tap outside still closes the menu (`@click.outside` on the header). It has room below (`pb-8`) for the card's shadow.
- Alpine `x-transition` runs on the frame with `[&>div]:` classes that move the card. The frame has a matching dummy opacity transition so Alpine waits for the card's slide before hiding it.

Checked at 440×956: the card slides from 102px above to its place in about 150ms, the closing frame shows the whole card rising, items work, taps below the card reach the page, and tapping outside closes it.

## 31. F9 Offers and Negotiation

**What:** a buyer can offer a price below the listing price; the seller accepts, declines or counters; the buyer accepts or declines a counter, or withdraws. Every step gives the other side 48 hours, and an accepted offer becomes the buyer's price at checkout for 48 hours.

**Why it works this way:** the SRS says offers must be below the price, sellers can accept, reject or counter, and offers expire after 48 hours. I decided that accepting an offer is a price for that buyer, not a hold: the listing stays on sale, so nobody is blocked by a deal that never gets paid.

**How it flows through MVC:**
- **Model:** `Offer`.
  - `scopeLive()` is "still in play" (pending, countered or accepted, and not past `expires_at`).
  - `Offer::pricesFor($buyer, $listings)` is the one place the agreed price is worked out: the accepted offer's price, or the listing price if the seller has since lowered it below that. The cart, checkout and the late-payment path all use it, so they can't disagree.
- **Policy:** `OfferPolicy` decides whose turn it is:
  - make: a student on someone else's active sale listing;
  - respond: the seller on a pending offer;
  - answerCounter: the buyer on a countered offer;
  - withdraw: the buyer while the offer is open.
- **Service:** `OfferService` locks the offer row (`FOR UPDATE`), re-checks the policy on the locked row and only then changes it, so a stale page gets "This offer has already been answered or has expired." instead of an error.
  - A double submit hits the database's partial unique index (one open offer per buyer per listing), and the service turns SQLSTATE 23505 into a friendly message.
- **Controller:** `OfferController` is thin: one Form Request (`OfferAmountRequest`, which accepts "1,200") for both offers and counters, and `Gate::authorize('view')` so outsiders get 403.
- **Views:**
  - the listing page panel (`offers/partials/panel`): the form, or your offer's state and its buttons; for the seller, "N offers waiting";
  - `/offers` with "Offers I made" and "Offers on my listings";
  - an "Offers" navbar link with a badge counting offers waiting on you.
- **Payment:** when the order is paid (`placed`), the listener `MarkOfferUsed` (on `OrderStatusChanged`, after the commit) marks the offer `used`. A cancelled checkout leaves it `accepted`, so the buyer can try again.
- **Expiry:** `offers:expire` runs every 10 minutes.

**Files:**
- **Logic:** `app/Services/OfferService.php`, `app/Policies/OfferPolicy.php`, `app/Exceptions/OfferRefusal.php`, `app/Http/Controllers/OfferController.php`, `app/Http/Requests/OfferAmountRequest.php`, `app/Listeners/MarkOfferUsed.php`.
- **Changed:** `app/Models/Offer.php`, `CartItem.php`, `CartService.php`, `CheckoutService.php`, `PaymentCallbackService.php`, `ListingController::show`, `AppServiceProvider`, `routes/web.php`, `routes/console.php`.
- **Views:** `resources/views/offers/*`, and one line in `listings/show`, `layouts/site`, `cart/partials/board` and `checkout/show`.
- **Tests:** `tests/Feature/Offers/*` (39).

**Not done:** real-time status updates. They need Laravel Reverb (F16, Jami's), so statuses refresh when the page loads; it's marked with a `shortcut:` comment in `OfferService`.

**Concepts to review:** row locks and re-checking a policy on the locked row; partial unique indexes; event listeners after commit; keeping one pricing rule in one place.

## 32. F10 Meetup and Handover Code

**What:** when the seller confirms an order, it gets a random 6-digit handover code.
- **The buyer** sees the code on the order page.
- **The seller** types it in to hand the order over; the old "Mark handed over" button is gone. Spaces are fine ("123 456").
- **Wrong codes:** each one counts, and the 5th locks the handover. The seller can then only cancel, which refunds the buyer.
- **Meetup:** either party proposes a place and a time (within 14 days), and the other agrees or suggests another.

**Key decision, the code is stored encrypted, not hashed:** the column was planned as `handover_code_hash`, but a hash can't be shown again, and the buyer needs to see the code whenever they meet the seller.
- A new migration renames it to `handover_code` (text), and `Order` uses Laravel's `encrypted` cast. It's in `$hidden`, so it never reaches JSON.
- The migration also clears the old bcrypt values and gives already-confirmed orders a fresh code, so teammates' existing databases don't crash trying to decrypt a hash.

**How:**
- **Counting wrong codes:** `OrderService::markHandedOver($order, $seller, $code)` compares with `hash_equals`. On a wrong code it saves the new attempt count, returns from the transaction, and only *then* throws `HandoverCodeWrong`. If it threw inside the transaction, the rollback would undo the count and the lock would never trigger.
- **Rules:** `OrderPolicy` gains `arrangeMeetup` and `agreeMeetup` (you can't agree to your own proposal), and `handOver` now also requires the handover not to be locked.
- **Meetups:** `MeetupService` follows the same lock-and-recheck pattern as `OrderService`.
- **Not required:** a meetup isn't needed to hand over (a seller might deliver some other way); the code alone confirms the handover.

**Checked end to end in the browser:** offer Tk 900 on a Tk 1,200 book → counter Tk 1,050 → accept → the cart shows Tk 1,050 with "Your offer" → pay on the fake gateway → the order item is Tk 1,050 → confirm → the buyer sees the code → meetup proposed and agreed → wrong code ("4 tries left") → right code → handed over.

**Files:** `database/migrations/2026_12_01_100000_store_handover_code_encrypted.php`, `app/Services/MeetupService.php`, `app/Http/Controllers/MeetupController.php`, `app/Http/Requests/HandOverRequest.php`, `app/Http/Requests/ProposeMeetupRequest.php`, `app/Exceptions/HandoverCodeWrong.php`, `app/Models/Order.php`, `OrderService.php`, `OrderPolicy.php`, `OrderActionController.php`, `OrderController.php`, `resources/views/orders/show.blade.php`, `DemoSeeder`, `tests/Feature/Orders/HandoverCodeTest.php` and `MeetupTest.php`; `docs/ERD.md` and the class diagram (the column rename).

**Concepts to review:** encryption vs hashing (which one can be shown again); why a counter has to be committed before throwing; `datetime-local` inputs and the app timezone (Asia/Dhaka).

## 33. Merged Arnab's F4 (listing expiry) into main and my branch

**What:** reviewed Arnab's PR #7 (F4: listings expire after 30 days, a reminder 3 days before, one-click renew), merged it into `main` on GitHub, then merged `main` into `amrakib`.

**Review:** read the whole diff and ran the suite on his branch as it was (385 passed, Pint passed) before merging. Things I checked:
- the expiry job locks listings in id order, like checkout, so the two can't deadlock;
- reserved listings never expire;
- renewing goes through `ListingPolicy::renew`.

**Conflicts (2):** in both, we had each added lines in the same place, so I kept both sides.
- **`routes/console.php`:** my `offers:expire` job and his `listings:expire` job.
- **`layouts/site.blade.php`:** my Offers link and his My listings renew badge. Arnab had replaced his Wanted badge with a shared `partials/nav-badge.blade.php`, so I switched my Offers badge to it and deleted my copy (`offers/partials/badge.blade.php`). It looks the same, and there's now one badge file for the whole navbar.

**How F4 meets F9:** an expired listing isn't `active`, so its offers stop: the offer badge and the listing page skip it, and accepting or countering is refused with "no longer on sale". Renewing makes it active again and leaves the offers alone.

**Commands:** `gh pr view 7`, `gh api -X PUT repos/amrakib/campustrade/pulls/7/merge -f merge_method=merge` (the GitHub CLI was newly installed with winget; `gh pr merge` hit a GitHub server error, so I used the REST endpoint), `git merge origin/main`.

**Result:** 446 tests pass (my 439 + his 7), Pint passes.

**Concepts to review:** a trial merge (`git merge --no-commit`, then `git merge --abort`); "both added" conflicts vs real ones; merging `main` into a feature branch.

## 34. A badge on Orders for orders waiting on me

**What:** the Orders navbar link (desktop and phone) now shows a count, like Offers. It counts orders where it's my turn to act in the app:
- as a seller, new paid orders I need to **Confirm** (`placed`);
- as a buyer, handed-over orders where I need to **Confirm receipt** (`handed_over`).

**Why not confirmed orders:** after confirming, the next step happens in person at the meetup. Counting those would leave the badge up for days with nothing to click.

**How:** the `layouts.site` view composer in `AppServiceProvider` adds `ordersWaiting` (one count query). The navbar shows it with the shared `partials/nav-badge.blade.php`, the same as Offers, My listings and Wanted. Screen readers hear ", 2 orders waiting for you".

**Files:** `app/Providers/AppServiceProvider.php`, `resources/views/layouts/site.blade.php`, `tests/Feature/Orders/OrderHttpTest.php` (one test: only my-turn orders are counted, and not for the other side).

**Concepts to review:** view composers (data every page's layout needs); grouping `orWhere` conditions in a closure so they don't leak into other filters.

## 35. Live updates with Laravel Reverb (F1-F4, F6-F10, F21)

**What:** pages update by themselves when something changes, without a refresh:
- **Navbar badges** (Orders, Offers, My listings, Wanted, cart) change the moment something happens, and a short note pops up in the corner ("Tanvir Ahmed offered Tk 800 for …", with a View link).
- **Order page:** confirmed, the handover code appearing, a meetup proposed or agreed, handed over, completed, cancelled.
- **Offers page and the offer panel on a listing:** new offers, counters, accepts, declines, withdrawals.
- **Listing page:** reserved, sold, back on sale, edited, withdrawn, expired; new questions and answers appear for everyone viewing it, guests too.
- **Cart, checkout and My listings:** items that get reserved or sold by someone else.
- **Wanted page:** new matches. **Home board:** "1 new listing · Show" instead of the board jumping while someone browses.

**Why Reverb, not Socket.IO:** Reverb is Laravel's own WebSocket server (PHP, `php artisan reverb:start`) and was already in the SRS stack. Socket.IO would need a separate Node server and our own bridge from Laravel, a second backend in another language. The team approved adding it.

**How it works:**
- **One message type.** `App\Events\LiveUpdate` (`ShouldBroadcastNow`, so no queue worker), sent only through `App\Services\LiveUpdates`.
- **Three kinds of channel:**
  - public `listings.{id}` for anyone viewing a listing; it carries no data, only which part changed;
  - public `board` for new listings;
  - private `App.Models.User.{id}` for one student: the topics to refresh, their navbar counts (`NavCounts`, the same numbers the layout shows) and a message.
- **The page decides what to redraw.** Each live part of a page has an id and `data-live="order:CT-… orders"`. When a message names one of its topics, `resources/js/live.js` fetches the same URL again and swaps only those parts. Alpine starts the new markup by itself.
- **Typing is safe:** if someone is typing in that part, or changed a field, it isn't swapped; a "This page has changed · Reload" note shows instead.
- **Sent after the commit** (`DB::afterCommit`), so nobody hears about a change that was rolled back.
- **Reverb down = nothing breaks.** A failed broadcast is logged with `report()` and never thrown, so checkout, offers and orders still work; pages just need a manual refresh.

**Where messages come from:**
- **Order status changes:** `PushOrderUpdate` listens to `OrderStatusChanged`, so every status change is covered in one place.
- **Wanted matches and expiry reminders:** `PushNotificationUpdate` listens to Laravel's `NotificationSent`, so Arnab's notifications needed no change.
- **Offers and meetups:** `OfferService` and `MeetupService`.
- **Questions:** `ListingQuestionController`.
- **Listings:** `ListingService::act()` (edits, status changes, deletes), `create` (the board) and `expireOld`, plus `CheckoutService::start` (reserved).

**Setup:**
- `php artisan install:broadcasting --reverb` added `laravel/reverb`, `laravel-echo` and `pusher-js`, `config/broadcasting.php`, `config/reverb.php` and `routes/channels.php`.
- Echo connects to the page's own host, so phones on the same Wi-Fi work. It is only loaded on pages that use it.
- Tests use `BROADCAST_CONNECTION=null`.
- `.env.example`, the README, CONTRIBUTING and the `composer dev` script now include Reverb.

**Problems:**
- `.env` ended up with `BROADCAST_CONNECTION` twice; I removed the duplicate.
- The running `php artisan serve --no-reload` keeps the environment it started with, so it kept using the old `log` broadcaster: channel login answered 200 with an empty body, and nothing was pushed. **After changing `.env`, restart the server.**
- Badge tests that checked a phrase was absent started failing, because the label now also sits in a `data-label` attribute. They now check for the spoken count instead.

**Checked in real browsers (Sadia, Tanvir and a guest at once):** an offer showed up on the seller's open offers page with the badge and a note; a counter changed the buyer's open listing page; a question appeared for a guest viewing the listing; a half-typed answer survived an update; the board button worked on PC and phone. I deleted the test offers and question afterwards.

**Files:** `app/Events/LiveUpdate.php`, `app/Services/LiveUpdates.php`, `app/Services/NavCounts.php`, `app/Listeners/PushOrderUpdate.php`, `app/Listeners/PushNotificationUpdate.php`, `resources/js/live.js`, `resources/js/echo.js`, `routes/channels.php`, the services and views above, `tests/Feature/Live/LiveUpdatesTest.php` (6 tests, including "still saves the change when Reverb is not running").

**Concepts to review:** WebSockets vs request/response; public vs private channels and channel authorization (`/broadcasting/auth`); `ShouldBroadcastNow` vs queued broadcasts; after-commit side effects; progressive enhancement (the page works without the live layer).

## 36. Full end-to-end test run, and Pest browser tests

**End-to-end run (not committed, it's a test harness):** I ran every feature in real browsers against a separate copy of the database (`campustrade_e2e`, port 8001, fake payment page), so my own demo data stayed untouched. 96 checks passed, with no JavaScript errors and no server errors:
- every main page on desktop and phone, with no sideways scrolling;
- cart add and remove in place;
- checkout with two sellers, a failed payment, and the 15-minute hold running out;
- the full handover: confirm, code, meetup proposed and agreed, wrong code, right code, received;
- a seller cancelling;
- offer, counter, accept and paying the agreed price, plus the offer rules;
- questions and answers;
- posting, editing, withdrawing, republishing, renewing (F4) and deleting a listing;
- a wanted match (F3) and search;
- the live updates for all of the above.

**Pest browser tests (committed):** `pestphp/pest-plugin-browser` (Composer, dev) and `playwright` (npm, dev), with Chromium from `npx playwright install chromium`. `tests/Browser/BuyingFlowTest.php` runs with `php artisan test` and has 5 tests:
- the main pages have no JavaScript errors, on desktop and phone;
- add to cart, then checkout shows the review with the right total;
- offer, counter, accept, then the cart shows the agreed price;
- the buyer sees the handover code, and the seller's wrong and right codes;
- ask a question, then the seller answers it.

**Limits of the plugin I hit:**
- Its built-in server doesn't read multipart forms (its code has a "@TODO files"), so the listing form can't be tested there.
- Its `attach()` is refused by this Playwright version.
- Pressing Pay on the checkout page hangs its server.
So paying and posting listings stay covered by the feature tests and the end-to-end run, and the checkout test has a `shortcut:` note.

**One app change:** the cart's in-place forms now send `URLSearchParams` instead of `FormData`. It's the same data in plain form encoding (there are no files), and every server reads it; before, the plugin's server saw an empty request.

**Setup for teammates:** `composer install`, `npm install`, `npx playwright install chromium`. Failure screenshots go to `tests/Browser/Screenshots` (git-ignored).

## 37. Code audit: security, bugs and dead code

I audited the riskiest parts: payments, authorization, uploads, raw SQL, unescaped output, dependencies and time handling. These were fixed, each with a failing test first:
- **Dependency security advisories:** Composer reported 5, all in Symfony (http-kernel, mailer, routing: forwarded headers changing URLs, a TLS bypass in mail). `composer update symfony/http-kernel symfony/mailer symfony/routing --with-dependencies` moved them to patched 7.4.x releases, and `composer audit` and `npm audit` are both clean now.
- **Database time zone:** the time columns store a time zone (`timestamptz`), but Laravel writes times without an offset, so Postgres reads them in its session time zone. My Postgres runs on Dhaka time, so I never saw it. On a teammate's machine left at UTC, every saved time would be 6 hours off: holds, offers, meetups, expiry. `config/database.php` now sets the pgsql `timezone` to the app's zone. Test: `tests/Feature/Database/TimezoneTest.php`.
- **Live update links:** the "View" link was a full URL. When the scheduler sends one (auto-complete, expiry reminders), it is built from `APP_URL` (localhost), which a phone can't open. `LiveUpdates` now sends just the path.
- **Sign-up flood:** `POST /register` had no rate limit, so a script could create accounts endlessly. It now allows 6 attempts a minute, like the other auth routes.
- **Dead code:** `Payment::isExpired()` had no callers (the hold expiry uses a query), so I deleted it.

Checked and fine:
- every query that takes user input is parameterised;
- the one `{!! !!}` prints fixed SVG art;
- photos are limited to JPG, PNG or WebP up to 2 MB, saved under random names;
- every action route needs a login and a policy check;
- the payment callback re-validates with the gateway and checks the transaction, amount and currency;
- deleting an account with orders is refused cleanly.

Not fixed, because they need a decision:
- **Email verification is off.** `User` doesn't implement `MustVerifyEmail` and the routes don't require `verified`, so anyone can sign up with someone else's university address. Turning it on is two lines, but sign-up then needs a real mail service; with `MAIL_MAILER=log` the link only appears in `laravel.log`.
- **SSLCommerz fail and cancel callbacks aren't signature-checked.** A forged "fail" could cancel someone's open checkout, but only with that payment's random 26-character transaction ID, which only the buyer sees. The fix is to check SSLCommerz's `verify_sign` hash, and it should be tested against the sandbox.
- **Cart double add (fixed later in the audit):** adding from two tabs at the same moment made both requests insert. The unique index stopped the second one, but with a database error, so a 500 page. `CartService::add` now uses Laravel's `createOrFirst`: insert, and if the index refuses, return the row that's already there.

## 38. Email verification, and signed SSLCommerz fail/cancel callbacks

The two security decisions left over from the audit, now fixed.

**1. Only real students can trade.**
- **Before:** anyone could sign up with someone else's university address and start trading.
- **Now:** `User` implements `MustVerifyEmail`, and the marketplace routes need `['auth', 'verified']`.
- **Flow:** signing up sends a link to the university inbox, and until it's opened, cart, checkout, offers, orders, questions, wanted and posting all redirect to "Check your email".
- **Profile stays open** with just a login, so a mistyped address can be fixed. The page names the address the link went to.
- **Demo accounts:** seeded users are already verified.
- **Locally,** `MAIL_MAILER=log` writes the email to `storage/logs/laravel.log` (search for `verify-email`). For real email, put SMTP settings in `.env` only; the README and `.env.example` explain how.
- **Checked in a real browser:** sign up, blocked from the cart, open the link, the cart works.

**2. Fail and cancel callbacks must be signed by SSLCommerz.**
- **The gap:** anyone can post to `/payments/sslcommerz/fail` or `/cancel`. A success is double-checked through SSLCommerz's validation API, but a fail or cancel was trusted as sent. Knowing a payment's `tran_id` was enough to cancel someone's checkout.
- **New interface method:** `PaymentGateway::isGenuineCallback($payload)`.
  - `SslcommerzGateway` checks `verify_sign` the way SSLCommerz's own PHP library builds it: the fields named in `verify_key`, plus `md5(store password)`, sorted by name, joined as `key=value&…`, then md5. `tran_id` must be among the signed fields, so a genuine signature can't be moved onto another payment.
  - The fake gateway trusts its own test page; it is refused in production anyway.
- **Unsigned or tampered fail/cancel callbacks** are logged and ignored, and the payment is unchanged.
- **Checked against the real sandbox:** I started a real sandbox payment and pressed SSLCommerz's own Cancel. Its signed callback passed the check, the payment was cancelled and the listing came back on sale.

**Tests:** `EmailVerificationTest` (the email is sent; 8 trading routes redirect when unverified; the profile stays open), `PaymentGatewayTest` (a signed payload passes; unsigned, tampered, wrong-password and unsigned-`tran_id` ones fail), and `CheckoutHttpTest` (forged fail/cancel ignored, signed ones honoured). 478 tests pass.

**Concepts to review:** signed callbacks (webhook signatures) vs asking the gateway; `MustVerifyEmail` and signed URLs; why the profile stays outside `verified`.

## 39. Sign in with Google

**What:** a **Continue with Google** button on the login and sign-up pages. Students whose university email runs on Google (BRACU's `g.bracu.ac.bd`) sign in with it and are verified at once, with no email link. Everyone else keeps the email link from entry 38.

**Rules:**
- **Allowed domains only:** the address must be one of the allowed university domains (`User::hasUniversityEmail`, the same check as sign-up), so personal Gmail is refused.
- **Verified by Google only:** Google must say the address is verified (`email_verified`).
- **Existing account:** the student is logged into it and keeps their name and password; Google counts as proof of the address, so it becomes verified.
- **New account:** created with Google's name, a random password (they can set one with "Forgot it?"), the campus from the email as usual, and already verified. `createOrFirst` means two callbacks at once can't make two accounts.
- **Backing out at Google** (or an expired sign-in) returns them to the login page with a message; nothing is saved.
- **Setup:** the button only shows once `GOOGLE_CLIENT_ID` is set, so teammates without Google credentials see the normal page.

**How:**
- `laravel/socialite` handles the Google part.
- `Auth\GoogleSignInController` has `redirect()` (to Google, with `prompt=select_account`) and `callback()`, on guest routes `auth/google` and `auth/google/callback` (throttled).
- The callback URL is built from the current request, so it works on any host Google allows.
- The button is `resources/views/auth/partials/google.blade.php`, with Google's G logo and an "or use your email" divider.

**Problem I hit:** I first caught every `Throwable` around Google's reply. A plain type error in my own code then showed up as "Google sign-in didn't finish", which hid the bug. Now only the two real failures are caught: `InvalidStateException` (expired or tampered sign-in) and Guzzle errors (Google refused, e.g. Cancel).

**Limit:** Google only accepts `localhost` or a real domain as a redirect, so Google sign-in works at `http://localhost:8000`, not from a phone on the PC's Wi-Fi address.

**To turn it on:** create an OAuth "Web application" client in Google Cloud Console with redirect URI `http://localhost:8000/auth/google/callback`, and put `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `.env` only.

**Tests:** `tests/Feature/Auth/GoogleSignInTest.php`, 7 tests:
- sends the student to Google;
- signs up a new BRACU student, already verified;
- signs in an existing account and verifies it;
- refuses personal Gmail and unverified addresses;
- handles backing out;
- shows the button only when set up.

485 tests pass.

## 40. Class diagram brought up to date

**What changed in `docs/class-diagram.puml` (the submission diagram):**
- **User:** `-emailVerifiedAt : Date` and `+hasVerifiedEmail() : boolean`, since verification is now a rule for trading (entry 38).
- **Order:** `-handoverCode : String`. It showed `handoverAttempts` but had missed the code itself since F10.
- **Offer:** `{static} +pricesFor(buyer : User, listings : Listing[]) : Map`, the one rule that applies an agreed offer price in the cart, at checkout and for late payments.
- **Payment:** removed `+isExpired()`, which I deleted from the code in the audit (entry 37).

**Not added:** the services and controllers from these last days (`LiveUpdates`, `NavCounts`, `GoogleSignInController`, the gateways' `isGenuineCallback`). This diagram shows entities only, by the CSE470 conventions.

**Mermaid view** (`docs/class-diagram.md`, Figure 1): the same User addition and Payment removal (it already had `handover_code`).

**Rendering:** there is no Java or PlantUML on my PC, so `class-diagram.png` and `class-diagram.svg` were rendered through the PlantUML web server, and Figure 1 through mermaid.ink, at the same width as before. Only the diagram text is sent. Figure 1 came out shorter (2400×1291), with the same classes in a more compact layout.

**Why `email_verified_at` was already there:** Laravel's starter `users` table includes it, ready for any app that turns on email verification. We only started using it in entry 38, so the ERD needed no change.

## 41. Class diagram made readable

**Problem:** about 25 associations end at `User`, and every one of those classes sat below it. Their lines bunched into User's bottom corners, and the multiplicities (`1`, `0..1`, `0..*`) printed on top of each other.

**Fix (layout only; no class, attribute or relationship changed):**
- The self-contained groups now sit above `User` using `-up-`: wallet (Wallet, WalletTransaction, PayoutRequest), moderation (Report, AdminAction) and chat (Conversation, Message). Their 9 lines reach User from the top, so the bottom edge carries fewer.
- More room between boxes: `nodesep 22 → 45`, `ranksep 60 → 80`.
- `skinparam linetype polyline`: straight segments instead of curves, easier to follow across the page.

**Tried and rejected:**
- `linetype ortho` (right-angled lines) gave every line its own spot on User, but lines ran on top of each other in shared channels, labels drifted away from their lines, and numbers collided at Listing and Report.
- Even wider spacing (`nodesep 70`) pushed the image past the PlantUML server's 4096-pixel limit and cut off the right edge.

Rendered at 3943 × 2420 through the PlantUML server, as in entry 40.

## 42. Class diagram: smooth curves, labels on their own lines, no merged lines

**Problem left after entry 41:** the lines didn't curve smoothly, numbers still overlapped near User, and association names floated between lines, so you couldn't tell which line "buys" or "sells in" belonged to.

**How I measured it instead of eyeballing:** two small scripts read the rendered SVG, where every line is a group with its path and labels.
- **Clashes:** multiplicity or name labels whose boxes overlap.
- **Merged lines:** two lines running within 4 px of each other for 45 px or more.
- **Ambiguous names:** an association name further than 18 px from its own line, or about as close to another line.

| Version | Clashes | Merged | Ambiguous names |
|---|---|---|---|
| Original (before entry 40) | 42 | 52 | not measured |
| Entry 41 (straight segments) | 9 | 10 | not measured |
| This version | 2 | 0 | 3 |

**What changed (layout only; a script confirmed every class, attribute and relationship is identical):**
1. **Layout engine `!pragma layout smetana`:** the Java version of Graphviz. It places each association name right beside its own line, and the lines are smooth curves again.
2. **Triangles written into the names:** Smetana doesn't draw PlantUML's automatic name triangles, so the names carry them (► ◄ ▲ ▼), pointing from the first class to the second as they sit in this layout. ▶ and ◀ showed as empty boxes in Arial, so I used ► and ◄.
3. **A wider User box:** its name is padded with non-breaking spaces, so its 26 lines have room to leave at different points.
4. **Placement hints chosen by a search:** `-up-`, `-left-`, `-right-` and longer links (`---`). A script tried one hint change at a time, rendered, scored and kept only improvements, with random shakes to escape dead ends. I ran three searches in parallel and took the best.

**Tools:** I installed Microsoft OpenJDK 21 (winget) and `plantuml.jar` in `~/tools/plantuml`, so diagrams render on my PC. The public PlantUML server rate-limited me (HTTP 509) after a few hundred renders. The search scripts are scratch tools and not in the repo.

**Problems hit:**
- **A fake perfect score:** one hint produced invalid PlantUML, the "render" was an error picture, and the checker scored it 0. The search now rejects any render with fewer than 31 classes.
- **Triangles moved the layout:** ▲ and ► aren't the same width, so I recomputed the triangles from the new layout and rendered again until nothing changed (one round).
- **A per-class `MinimumWidth` skinparam was ignored,** hence the padded name.

**Still imperfect:** 2 pairs of numbers touch, and 3 names have another line crossing them. Fixing the last few would mean drawing by hand (e.g. draw.io) or dropping links.

**Note for editing the diagram later:** if you move classes, check each triangle still points from the first class to the second; the header comment in `class-diagram.puml` says so.

## 43. Merged Jami's F16 chat and F17 notifications, and fixed the navbar they broke

**Review of Jami's branch (`origin/jami`, one commit):**
- **Automated tests:** all 525 pass on his branch, and Pint is clean.
- **Merge:** it merges into `amrakib` with no conflicts.
- **Code:** permissions are checked through `ConversationPolicy` and the notification routes. Alerts go out after the data is saved. Stored links are checked to be paths on this site, so an alert can't send anyone elsewhere. It reuses my `LiveUpdates`.

**My full browser run on the merged code (117/117, against a throwaway copy of the database):** all earlier flows, plus chat and notifications:
- "Message seller" opens a thread;
- the seller's inbox, badge and pop-up update live;
- opening the thread clears the badge and shows "Seen" to the sender;
- replies appear live, with no extra pop-up for the chat being read, and Enter sends;
- a third student gets 403 reading or writing in someone else's thread, and the seller has no "Message seller" on their own listing;
- the notification centre lists offer and order alerts, the bell shows the unread count, "Open and mark read" goes to the page, and "Mark all as read" clears it.

**Two layout bugs the merge brought, which only a real screen shows (fixed in `layouts/site.blade.php`):**
1. **Phones lost the menu button.** The new bell in the phone header made it about 40 px too wide for a 390 px phone, so the ☰ button sat entirely off the right edge. Phone users couldn't reach Orders, Offers, My listings, Messages or Log out. Fix: the phone header keeps just the cart and the menu. Notifications is already in the menu with its count.
2. **The desktop navbar overflowed at 1024 px.** With Messages and the bell added, the links collided ("Browse it works"), "My listings" wrapped, and Log out went 70 px off-screen. Fix: the full link row starts at 1280 px (`xl`) instead of 768 px (`md`); below that, the menu.

**Checked at 360, 390, 768, 1024, 1279, 1280 and 1440 px:** no sideways scrolling anywhere. The menu button is on screen below 1280 px, and the menu has Messages and Notifications. The desktop links appear from 1280 px. The cart badge still updates in place.

**Left for later:** every alert also sends an email during the request. That's harmless with `MAIL_MAILER=log`, but with real email each action would wait for the mail server. The fix is to send them in the background with a queue worker.

## 44. Chat and notifications brought into the Rickshaw Enamel design, and an unread dot on the phone menu

**How I reviewed it (impeccable critique):** two independent reviews.
- **Design review:** judged the pages against `DESIGN.md` and the house pages (Orders, Offers).
- **Detector and browser review:** the impeccable detector, plus measured contrast, tap targets, focus, numerals and phone layout.

Both ran on a throwaway copy of the database with demo chats and alerts.

**What didn't match the design system, and what I changed:**
- **Unread shown by tint alone** (`bg-marigold/15`) breaks "state is a material plus a word". Unread rows now carry an ink "New" tag (the selected-chip inversion), sitting with the time so long titles don't push it to its own line.
- **Marigold on things that aren't actions:** own chat bubbles and every avatar disc. Bubbles are now white (theirs) and tin (yours), both ink-outlined; which side they sit on says who wrote. Avatars became the item's photo, because students think in items. Marigold is back to the unread count and the Send button only.
- **No tabular numerals** on times, dates, order codes and prices. Every one now uses `.numerals`.
- **A card inside a card:** chat bubbles inside a white plate. The messages now sit on the page ground between two dashed rules, and the reply box is its own plate.

**UX fixes:**
- **The thread is built around the trade.** A strip with the item's photo, title, price, "You're buying from / selling to", its live status (On sale / Reserved / Sold) and "View item". Messages get day dividers and times only.
- **The reply box always fits on a phone:** the message area stops short of the screen bottom. The text box and Send sit side by side.
- **Enter sends only with a real keyboard** (`pointer: fine`) and never mid-word in an input method, so Bangla typing works. The hint only shows where it applies. A second tap can't send twice.
- **Screen readers** hear new messages: the live region is now the stable wrapper, not the part live updates replace.
- **The inbox** gets All / Buying / Selling chips like Orders and Offers, item-first rows that lift on hover, a "You:" prefix on your own last line, and short times.
- **The notification centre:** every row is one big button (it was a 24 px link), grouped by day. "Mark all as read" moved into the chip row. The empty state no longer promises emails that aren't sent yet.
- **The phone menu button gets a marigold dot**, with spoken text, when there are unread messages or notifications. `live.js` keeps it current.
- **Styled 403 and 404 pages** with the stamp, plain words and a way back. Before, a stranger opening someone's chat saw Laravel's bare 403.

**Checked:**
- the detector reports no findings on the changed views;
- no sideways scrolling at 390 and 1280;
- the reply box is in view with a 25-message thread, even on a 375 × 667 phone;
- all text inside the pages is at least 6.9:1 contrast;
- 526 tests pass, including a new one for the inbox split.

**Left as is:** the 32 px chips and 24 px text links. They meet WCAG AA (24 px) and match every other page.

## 45. Fewer emails, sent in the background

**Problem:** F17 emailed every alert (offers, counters, meetups, orders, chat), during the request. One trade can make 8 to 10 alerts, so students would learn to ignore CampusTrade mail. And with real SMTP, every click would wait 1 to 3 seconds for the mail server.

**Email policy (only what a student must act on and may miss):**
- a **new paid order** to the seller;
- a **cancellation** to both students;
- a **chat message still unread after 15 minutes**, at most one per unread thread (Jami's folding). If they read it in the app first, no email.

Everything else (offers, confirmations, meetups, handovers, wanted matches, expiry) stays in the app: the centre, the badges and the live pop-ups.

**How:**
- `NotificationService::notify()` now defaults to `email: false`. `PushOrderUpdate` passes `email: true` for Placed and Cancelled, and `ChatService` passes it for messages.
- `ActivityNotification` implements `ShouldQueue` with per-channel connections: `database` on `sync`, so the centre entry and badge counts update at once, and `mail` on the app's queue (`QUEUE_CONNECTION=database`, the `jobs` table).
- Chat emails get `withDelay(15 minutes)` (the delay is set in `config/campustrade.php`). `shouldSend()` checks, at the moment the worker sends it, that the alert is still unread.

**Running it:** `php artisan queue:work` beside the server; the README and CONTRIBUTING say so. Without it, emails wait safely in `jobs`. Real SMTP is still not set up; with `MAIL_MAILER=log` the emails land in `laravel.log`.

**Tests** (`tests/Feature/Notifications/EmailPolicyTest.php`):
- an offer alert has no email;
- a new order emails the seller, but its confirmation doesn't email the buyer;
- a cancellation emails both;
- a chat alert is saved at once while its email waits 15 minutes in `jobs`, and is dropped once read;
- the real worker (`queue:work`) sends the queued emails.

Jami's two tests that assumed "email by default" were updated. 532 tests pass.

**Mistakes in my own tests along the way:**
- `Queue::fake()` also fakes the instant `sync` queue, so the centre entry never saved. I switched to the real database queue.
- A queued job is named after its notification, not `SendQueuedNotifications`.

## 46. Merged Arnab's F5 (similar items and For You), PR #9

**What:** reviewed and merged Arnab's PR #9, F5 recommendations:
- **Similar items** under each listing: up to 4 active listings of the same category and type, within ±30% of the price, closest first.
- **A For You page** (`/for-you`) built from the student's viewing history (`listing_views`).
- **Navbar:** signed-in students see "For you" in place of "How it works", which stays for guests and in the footer.

**Review:**
- every raw SQL fragment uses bound parameters, and prices are compared as Postgres `numeric`, not PHP floats;
- a student's own listings never appear, and the seller's own visits aren't recorded;
- views are one upsert per visit;
- photos, categories and sellers are eager-loaded, so there's no lazy loading on the cards.

**Checks:** a trial merge into the current `main`, which already had my email/queue and navbar changes, had no conflicts. On the merged code, 538 tests pass (532 plus his 6), and Pint is clean. Merged on GitHub with `gh pr merge 9 --merge`, then fast-forwarded `amrakib` to the same commit.

## 47. Full end-to-end run after F5, F16/F17 and the email queue

On a throwaway copy of the database: **125/125 checks pass**. The only console errors are the two expected 403s (Farhan refused someone else's chat). The new checks since the last run:
- **F5:** the For You link is in the navbar; Similar items appears under a textbook, lists other textbooks and not the open one; For You suggests textbooks after viewing one.
- **Email queue:** a two-seller checkout queues exactly 2 emails (one per seller) and sends none during the click. Every queued email matched the policy: new orders to sellers, the cancellation to both, and unread chats (dropped later because both read them). Offers queued none. The demo seeder's paid order also queues one email when you reseed.
- **The phone menu dot** shows while something is unread and disappears once everything is read.

The rest is unchanged and still passing: every page on phone and desktop, cart, checkout, failed payment, the 15-minute hold, handover code, meetup, cancel, offers, questions, listings, wanted, search, chat and the notification centre. For You and Similar items also look right on phone and desktop (house listing cards, no sideways scrolling).

**Test-side fixes, not app bugs:**
- the faker-named demo users get new emails on every reseed, so For You now uses Nusrat;
- notification rows are now tapped as whole buttons;
- the queue check counts only what the checkout adds.

## 48. Merged Ankon's F11/F12 (rental booking and returns), PR #10

**What:** reviewed and merged Ankon's PR #10:
- **F11 booking:** a student picks a date range on a rent listing (`/listings/{id}/rent`), pays rent + deposit through the same payment gateway (`payments.purpose = rental`), and the rental becomes confirmed when the payment succeeds. Unpaid bookings are released after the hold by `rentals:release-unpaid` (every minute).
- **F12 return:** the owner marks the item picked up (from the start date), then checks it back in. The late fee is daily rate x late days; late and damage fees come out of the deposit, the rest is refunded, and anything above the deposit is shown as owed. The renter gets a "Deposit settled" alert.

**Review:**
- money is added up in poisha;
- booking locks the listing, checks overlaps in code and relies on the `rentals_no_overlap` constraint as the backstop (SQLSTATE 23P01 becomes a validation error);
- pick-up and settle lock the rental and re-check `RentalPolicy`;
- both forms validate on the server (`StoreRentalRequest`: start from today, at most 30 days; `SettleRentalRequest`: return date between pick-up and today, damage notes required with a fee);
- the owner gets an email for a new booking, which fits the email policy (something they must act on).

**Checks:** no conflicts (his branch started from the current `main`). 567 tests pass (538 plus his 29), and Pint is clean. A full browser run on a throwaway database passed every scenario, including a new rental one: book 3 days and pay (Tk 1,350 rent + Tk 5,000 deposit), overlapping dates refused, owner sees it under Lending, picked up, returned with a Tk 500 damage fee and Tk 4,500 refunded, renter alerted. The rental pages fit a phone screen. Merged on GitHub with `gh pr merge 10 --merge`, then fast-forwarded `amrakib`.

**Notes for later (not blockers):**
- desktop has no Rentals link (only the phone menu and the chip on Orders);
- a rental returned early still blocks its dates until the booked end date;
- rental pages don't update live;
- the owner isn't credited the rent until the wallet (F20) exists;
- the `Payment::updated` hook runs on every payment change and returns early for non-rental payments.

## 49. Final check of the whole project: merges, bugs, menus and packages

**What:** I merged the last three pull requests (Arnab's F1 form, Ankon's F13 to F15, Jami's F18 to F20), then read every controller, service and policy again, whoever wrote it, and fixed what was wrong. The numbered list of all 22 problems is in `check.md`.

**Why it was needed:** each feature passed its own tests, but the joins between them had gaps. The worst ones:
- **Checkout crashed for everyone** after the coupon merge: the closure inside `DB::transaction()` used `$couponCode` without listing it in `use (...)`.
- **Money got stuck.** A cancelled order said "refund due" but nobody was paid back, and a provider was never paid for a session. Now every cancel, late payment and finished session goes through `WalletService`.
- **Suspension had holes.** A suspended seller's listings stayed on sale, and the account could be deleted and made again.

**How a refund flows through MVC:** the buyer clicks Cancel order → `OrderActionController` checks `OrderPolicy` → `OrderService::cancel` opens a transaction, locks the payment and then the listings, changes the status, puts the listings back on sale and calls `WalletService::refundOrder` → the ledger row and the balance are saved together → after the commit the buyer gets a notification → the order page shows where the money went.

**Design changes:**
- The navbar fits on one line again. Rentals, Sessions, Wallet, Profile and Log out moved into a menu behind the avatar. Desktop and phone menus now read the same list, so a new page is one line.
- Signing in opens the board, not the empty starter page. The profile page uses our own design.
- On phones, rows of orders, rentals, sessions and the wishlist wrap instead of squashing the title.

**Files:** `check.md` (the list), `CONTRIBUTING.md` (where to find each feature), migration `2027_01_01_100000_refunds_service_earnings_and_early_returns.php`, and the services named in `check.md`.

**Commands:** `php artisan migrate` (new wallet entry types, and a returned rental no longer blocks its dates), `composer audit`, `npm audit`, and the four test suites.

**Problems on the way:**
- Git Bash turned `/wallet` into a Windows path when I passed it to a script; `MSYS_NO_PATHCONV=1` stops that.
- One live-update check failed once while three test suites ran together, then passed four times on its own: it was waiting time, not a bug.

**Concepts:**
- **Idempotent:** doing it twice has the same effect as once. A unique index on (type, source) means an order can never be refunded twice.
- **Lock order:** if everyone locks payments, then listings, then the coupon, two requests can never wait for each other (a deadlock).
- **After commit:** alerts are sent only when the change is really saved, so nobody hears about something that was rolled back.

## 50. Second round of the final check: clicking everything, and tidier files

**What:** I checked the site the way a stranger would. A small script opened every page as a guest, a buyer, a seller and an admin, pressed every button once and sent every form empty and full of nonsense. I also placed orders by hand in a real browser. That found seven more problems (numbers 23 to 29 in `check.md`).

**Why the normal tests missed them:** a test checks what I thought of. Nobody had thought of `/listings/99999999999999999999999`: the number is longer than the database can hold, so the query itself failed and the page crashed.

**The fixes that matter most:**
- **Ids in addresses:** `Route::patterns()` at the top of `routes/web.php` says what an id looks like, once, for every route. It replaced about 50 copies of `->whereNumber(...)`.
- **Text the database can't store** (a broken character, a null byte) is refused by the middleware `RejectBrokenText` before any controller runs.
- **Who may trade:** 14 places asked "is this an admin?" or "is this student suspended?" in their own way, and five forgot the admin part. Now `User::canTrade()` and `User::tradeBan('buy')` answer it for everyone.
- **Admins** land on the admin pages after signing in and see only the links they can use.

**Tidier files:**
- `resources/js/app.js` only starts things now. The board, cart, navbar and live updates have their own files, and the Alpine components are in `resources/js/components`.
- `resources/css/app.css` keeps the colours and sizes; the rest is split by part of the page. I compared the built file before and after: the same 126 rules.
- Every input uses one `.field` class instead of 17 pasted copies.
- `axios` came with the starter kit and nothing used it. Without it the page script went from 140 kB to 75 kB.

**How a request flows now:** browser → `RejectBrokenText` → the id rule on the route → sign-in and email checks → controller → policy (`canTrade`) → service → model.

**Commands:** `php vendor/bin/pest --parallel --testsuite=Unit,Feature`, `npm install` (one package less), `npm run build`.

**Concepts:**
- **Middleware:** code every request passes through before it reaches a controller; the right place for a check that has nothing to do with one feature.
- **One source of truth:** when a rule is written in 14 places, one of them will be wrong. Write it once and ask it.
