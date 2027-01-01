# Contributing to CampusTrade

Guidance for everyone working in this repository. Read it before your first commit.

## Project
CampusTrade: a campus marketplace where university students buy, sell and rent items and book peer
services. CSE470 Software Engineering project, team of four, four one-week sprints.
**Read `docs/SRS.md` first.** Features are numbered F1–F21 there (F21 was added during development); Section 5 says who owns which.
Schema: `docs/ERD.md`. Product context: `PRODUCT.md`. Setup and run commands: `README.md`.

## Stack and hard constraints
- PHP 8.3, Laravel 12 (MVC), Breeze (Blade) auth, Pest tests.
- Views: Blade + Tailwind CSS 4 + daisyUI 5 + Alpine.js, built with Vite.
- PostgreSQL 16 via Eloquent (tests also run on PostgreSQL: `campustrade_test`).
- Real-time: Laravel Reverb + Echo. Send updates with `App\Services\LiveUpdates`: it waits for the commit, and a Reverb error never breaks the action.
- Payments: SSLCommerz sandbox only.
- Pure server-rendered MVC. No React, Vue, Inertia or a separate frontend.
  MERN, Django and Flask are prohibited by the course.

## Structure (SRS 4.2)
- `app/Models`: data, relationships and status rules (e.g. `Order::transitionTo`).
- `app/Http/Controllers`: thin; validate with Form Requests (`app/Http/Requests`),
  authorize with Policies (`app/Policies`), delegate multi-step logic to services (`app/Services`).
- `resources/views`: Blade only displays data and collects input; no queries, business rules or money maths.
- `app/Enums`: status enums (string-backed); migrations mirror them as CHECK constraints.
- Business numbers live in `config/campustrade.php` (commission, hold minutes, expiry days, email domains).
- Tests: `tests/Feature/<Feature>/` (e.g. `tests/Feature/Cart`, `tests/Feature/Checkout`).

## Where to find each feature
Every feature follows the same path: route (`routes/web.php`, in feature order) → controller → service → model, with its
pages in `resources/views` and its tests in `tests/Feature`. To change a feature, start at its service.

| Feature | Controller | Service or rule | Pages | Tests |
|---|---|---|---|---|
| F1 Listings, F4 expiry | `ListingController`, `ListingActionController` | `ListingService`, `ListingPolicy` | `listings` | `Listings` |
| F2 Search | `LandingController` | `Listing` scopes, `LandingSearchRequest` | `landing`, `partials/landing-fresh` | `Search` |
| F3 Wanted | `WantedRequestController` | `WantedRequestService` | `wanted` | `WantedRequests` |
| F5 For You | `RecommendationController` | `RecommendationService` | `recommendations` | `Recommendations` |
| F6 Cart | `CartController` | `CartService`, `CartSummary` | `cart` | `Cart` |
| F7 Checkout, payments | `CheckoutController`, `PaymentCallbackController` | `CheckoutService`, `PaymentCallbackService`, `Payments` | `checkout`, `payments` | `Checkout` |
| F8 Orders | `OrderController`, `OrderActionController` | `OrderService`, `Order::transitionTo` | `orders` | `Orders` |
| F9 Offers | `OfferController` | `OfferService` | `offers` | `Offers` |
| F10 Meetup, handover | `MeetupController`, `OrderActionController` | `MeetupService`, `OrderService` | `orders` | `Orders` |
| F11, F12 Rentals | `RentalController`, `RentalActionController` | `RentalBookingService`, `RentalReturnService` | `rentals` | `Rentals` |
| F13 Sessions | `ServiceBookingController`, `ServiceSlotController` | `ServiceBookingService`, `ServiceSlotService` | `services` | `Services` |
| F14 Wishlist | `WishlistController` | `WishlistService`, `ListingWishlistObserver` | `wishlist` | `Wishlist` |
| F15 Coupons | `Admin/CouponController`, `CheckoutController` | `CouponService` | `admin/coupons`, `checkout` | `Coupons` |
| F16 Chat | `ConversationController`, `MessageController` | `ChatService` | `chat` | `Chat` |
| F17 Notifications | `NotificationController` | `NotificationService`, `NotificationPresenter` | `notifications` | `Notifications` |
| F18 Reviews | `ReviewController`, `SellerController` | `ReviewService` | `reviews`, `sellers` | `Reviews` |
| F19 Moderation | `ReportController`, `Admin/*` | `ReportService`, `ModerationService` | `reports`, `admin` | `Moderation` |
| F20 Wallet | `WalletController`, `Admin/PayoutController` | `WalletService` | `wallet`, `admin/payouts` | `Wallet` |
| F21 Questions | `ListingQuestionController` | `ListingQuestionPolicy` | `components/listing-questions` | `Questions` |

- **Scripts:** `resources/js/app.js` only starts things. Alpine components (`x-data="..."`) are in `resources/js/components`; the board,
  the cart, the navbar and live updates each have their own file next to it.
- **Styles:** `resources/css/app.css` holds the colours and sizes; each part of the look has its own file next to it (`components.css`, `board.css`, `navbar.css`, ...).
- **A new id in an address** (`/things/{thing}`): add `thing` to the list at the top of `routes/web.php`, so a made-up id is a 404.
- **A new page in the menus:** add one line to `$bar` or `$account` at the top of `resources/views/layouts/site.blade.php`.
- **A new admin page:** add its route to the `admin` group and its tab to `resources/views/admin/partials/nav.blade.php`.
- **A message after a form:** `->with('status', 'A full sentence.')`. The layout shows it, so pages don't print it themselves.

## Already built: reuse it, don't rebuild it
| Feature | Where | What others use it for |
|---|---|---|
| F6 Cart | `App\Services\CartService`, `CartSummary` | `CartSummary::poisha()` and `money()` / `moneyFromDecimal()` for every price |
| F7 Checkout | `App\Services\CheckoutService` | holds listings (`reserved`) for 15 minutes, one order per seller |
| F7 Payments | `App\Services\Payments\PaymentGateway` (`SslcommerzGateway`, `FakeGateway`), `PaymentCallbackService` | rentals (F11/F12) and service bookings (F13) take payments through the same gateway, with `payments.purpose` = `rental` / `service` |
| F8 Orders | `Order::transitionTo()` + `order_status_histories`; actions in `App\Services\OrderService`, rules in `OrderPolicy` | the only way an order's status may change. Every change fires `App\Events\OrderStatusChanged` (after commit): listen to it for notifications (F17) and wallet credit on `completed` (F20) |
| F16 Messaging | `App\Services\ChatService`, rules in `ConversationPolicy`, pages under `resources/views/chat` | one thread per (listing, buyer). Link to it with `route('conversations.start', $listing)` (POST); unread count is `NavCounts['messages']` |
| F17 Notifications | `App\Services\NotificationService`, `App\Notifications\ActivityNotification`, `NotificationPresenter`, page `/notifications` | the one way to alert a student: stored for the centre, emailed, live. See below |
| F11/F12 Rentals | `App\Services\RentalBookingService` (book, cancel), `RentalReturnService` (pick up, settle) | `RentalStatus::blocking()` says which rentals hold their dates |
| F13 Sessions | `App\Services\ServiceBookingService` | books, cancels and finishes a session, with its refund or the provider's earnings |
| F14 Wishlist | `App\Services\WishlistService`, `ListingWishlistObserver` | price drops and sales alert by themselves on any `Listing` save; a mass `update()` skips it, so announce those sales yourself (see `PaymentCallbackService`) |
| F15 Coupons | `App\Services\CouponService` | `quote()` checks a code, `redeem()` uses it inside the checkout transaction; `Order::paidPoisha()` is what an order really cost |
| F18 Reviews | `App\Services\ReviewService`, `OrderPolicy::review`, `User::recalculateTrustScore()`, public page `/sellers/{user}` | the buyer of a completed order rates the seller once; `reviews` is polymorphic, so a rental or booking review is a new `reviewXxx()` method that associates the rental/booking as `reviewable` |
| F19 Moderation | `App\Services\ReportService`, `ModerationService`, `EnsureAdmin` (`admin` middleware), pages under `/admin` | students report listings and students at `/report`; admins dismiss, warn, remove a listing or suspend; every action is logged in `admin_actions` |
| F20 Wallet | `App\Services\WalletService`, pages `/wallet` and `/admin/payouts` | the only way money enters or leaves a wallet. See below |

Where your feature plugs into checkout:
- **F1 Listings (Arnab):** a listing that is `reserved` or `sold` must not be edited or deleted
  (`Listing::hasActiveOrder()` covers deletes). Changing the price of an `active` listing is fine:
  checkout refuses if the total changed since the buyer's review page.
- **Money in and out (F20):** never edit `wallets.balance`. Call `WalletService` inside the transaction that earns or returns the money;
  each credit and refund can happen once per source (a database index guarantees it).
  | When | Method |
  |---|---|
  | an order is completed | `creditSale` |
  | a rental is returned | `settleRental` (rent and fees to the owner, rest of the deposit to the renter) |
  | a session is finished, or the student didn't turn up | `creditService` |
  | a paid order is cancelled | `refundOrder` |
  | a paid rental or session is cancelled, or a payment came too late | `refundPayment` |
  | anything new | `credit($user, $type, $poisha, $source, $description)` with an integer `$poisha` |
- **Putting listings back on sale:** use `Listing::putBackOnSale()`. It keeps a suspended seller's listings off the board (F19).
- **F18 Reviews:** orders, rentals and sessions can each be reviewed once by the one who paid. For something new, add a `reviewXxx()` method
  to `ReviewService` and a `review` rule to its policy; the panel is `resources/views/reviews/panel.blade.php`.
- **F17 Notifications (Jami): done.** Offers (F9), orders (F8), meetups (F10) and chat messages (F16) already leave an alert.
  For a new feature, call it **after the transaction commits**:

  ```php
  app(\App\Services\NotificationService::class)->notify(
      $user, 'rental', 'Rental confirmed', 'Your booking for Desk lamp is confirmed.', route('rentals.show', $rental),
  );
  ```
  `kind` picks the icon; the list is `NotificationPresenter::ICONS` (`offer`, `order`, `rental`, `service`, `wallet`, …). The student gets it in
  the notification centre and as a short live message. **No email by default:** pass `email: true` only for something they
  must act on and may miss (today: a new paid order, a cancellation, a chat message still unread after 15 minutes).
  Emails go through the queue, so run `php artisan queue:work`. Pass `toast: false` if you already send your own live
  message (as offers and orders do), `key: '...'` to fold repeats while one is unread.
  A mail or database error is logged, never thrown.

## Rules
- Passwords hashed with bcrypt (Laravel default). CSRF on every form (`@csrf`).
- Server-side validation for every input; clear field-level error messages.
- Only university emails can register; the allowed domains and their campus codes are in `config/campustrade.php`
  (`CAMPUSTRADE_EMAIL_DOMAINS` overrides them). `users.campus` (e.g. `bracu`) follows the email automatically: use it, never university names, on pages.
- Checkout, rental booking and wallet updates run inside `DB::transaction()`.
- Money: integer poisha (Tk × 100) in PHP via `CartSummary::poisha()`, `numeric(10,2)` in the database.
  Never add up prices as floats.
- Locks: always lock **payments first, then listings, then the coupon** (`Listing::lockForCheckout()`, SELECT ... FOR UPDATE
  in id order). Any other order can deadlock against checkout.
- F11: never bypass the `rentals_no_overlap` exclusion constraint; turn SQLSTATE 23P01
  into a validation error (`Rental::isOverlapViolation`).
- Don't edit an already-shared migration; add a new one.
- Never invent user counts, reviews or testimonials; no university names or branding on public pages.

## Running it
- `php artisan schedule:work` in a second terminal: it frees unpaid checkout holds every minute.
- `php artisan reverb:start` in a third terminal for live updates (badges, order, offer and listing pages).
- `php artisan queue:work` in a fourth for emails (new orders, cancellations, unread chats). Without it they wait in the queue.
- `PAYMENT_GATEWAY=fake` (the default) gives a local payment page with Pay / Fail / Cancel, so you
  don't need SSLCommerz credentials. Use `sslcommerz` only with sandbox keys in your own `.env`.
- In development, a missing `with()` (lazy loading) throws an error on purpose
  (`Model::shouldBeStrict`). Eager-load what the view needs.

## UI
- Follow `docs/DESIGN.md` (summary) and `DESIGN.md` (full system).
- Tokens live in the `@theme` block and the daisyUI `campustrade` theme in `resources/css/app.css`.
  Reuse existing components (`.plate`, `.btn-paint`, `<x-listing-plate>`, `<x-icon>`) before adding new ones.
- Every page: responsive, with empty, loading and error states.

## Workflow
- Work on your own branch, named after you (e.g. `amrakib`); small, clear commits.
  Merge into `main` only when the team agrees.
- Never commit `.env` or secrets. Keep `.env.example` complete when adding settings.
- Personal editor and tool config files stay out of git (see "Local tool settings" in `README.md`).
- Ask the team before adding any Composer or npm package.
- Before committing: `php artisan test` (all green) and `vendor/bin/pint`.
- Reset demo data: `php artisan migrate:fresh --seed`.
