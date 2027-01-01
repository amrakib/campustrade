# Final check: progress

What has been checked and fixed in the final touch-ups, and what is left. Anyone on the team can carry on from
the first unticked box. Tick a box only after its test passes.

**Carry on like this**
1. `git pull`, then `composer install`, `npm install`, `npm run build`, `php artisan migrate`.
2. Run the checks (in this order, about 3 minutes in total):
   ```
   php vendor/bin/pest --parallel --processes=8 --testsuite=Unit,Feature
   php vendor/bin/pest --testsuite=Concurrency
   php vendor/bin/pest --testsuite=Browser      (after npm run build)
   php vendor/bin/pint --test
   ```
3. Fix one thing at a time, with a test, and add a line here.

## 1. Merged into main
- [x] PR #12 (Arnab, F1 listing form), PR #11 (Ankon, F13 to F15), PR #13 (Jami, F18 to F20). All four test suites pass.

## 2. Bugs found and fixed
| # | Feature | What was wrong | Fixed in |
|---|---|---|---|
| 1 | F7/F15 | **Every checkout crashed**: the coupon code was not passed into the checkout transaction | `CheckoutService::start` |
| 2 | F8/F20 | A cancelled paid order said "refund due", but the buyer never got the money | `WalletService::refundOrder`, called by `OrderService::cancel` |
| 3 | F7/F11/F13 | A payment that came after the hold ran out was kept and never refunded | `WalletService::refundPayment` |
| 4 | F13/F20 | Providers were never paid for a session; a cancelled session was never refunded | `WalletService::creditService`, `ServiceBookingService` |
| 5 | F15/F7 | A late payment that used a coupon could crash (usage limit) or never get its order | `CouponService::syncPayment`, `PaymentCallbackService` |
| 6 | F15 | Cancelling a checkout locked the coupon before the listings, so it could deadlock with another checkout | `CheckoutService::cancel` |
| 7 | F14 | "A saved item was sold" was never sent for a sale through checkout; alerts could also come from a change that was rolled back | `WishlistService`, `PaymentCallbackService` |
| 8 | F19 | A suspended seller's listings stayed on sale | `ModerationService::suspendFromReport`, `Listing::putBackOnSale` |
| 9 | F11 | A paid rental could not be cancelled, so the money was stuck if the owner never handed the item over | `RentalBookingService::cancel` |
| 10 | F11/F12 | An item returned early still blocked its remaining dates | migration `2027_01_01_100000`, `RentalStatus::blocking` |
| 11 | F13 | One provider could be booked twice at the same time through two services | `ServiceBookingService::isTaken` |
| 12 | F18 | Completed sessions could not be reviewed ("one review per completed transaction") | `ReviewService::reviewBooking` |
| 13 | F12/F20 | Two rentals settled at once between the same two students could deadlock | `WalletService::settleRental` |
| 14 | Sign-in | Someone could register with another student's email, never verify it, and keep that password after the real owner signed in with Google | `GoogleSignInController` |
| 15 | F19 | A suspended student could delete the account and sign up again with the same email | `ProfileController::destroy` |
| 16 | F1/F2/F7/F19 | Links with broken parameters (`?coupon[]=x`) crashed the page instead of being ignored | `CheckoutController`, `ListingController`, `ReportController` |
| 17 | F21/F17 | Questions and answers never reached the notification centre | `ListingQuestionController` |
| 18 | Account | Signing in led to an empty page with the Laravel logo; the profile page looked the same | `routes/web.php`, `resources/views/profile` |
| 19 | Menus | Rentals and Sessions had no link on desktop, and the navbar wrapped onto two lines | `resources/views/layouts/site.blade.php` |
| 20 | F14, F11, F13, F20 | On phones the wallet scrolled sideways, and rows of the wishlist, rentals and sessions were squashed | their `index` and `show` pages |
| 21 | F14/F15 | The same success message showed twice | `wishlist/index`, `admin/coupons/index` |
| 22 | Packages | Known security problems in 14 PHP packages (Laravel, Symfony, Guzzle and others) and in axios | `composer.lock`, `package-lock.json` |
| 23 | Every page with an id | An address with a made-up long id (`/listings/999…`) or a broken character in the search crashed the page (500) | `routes/web.php` (one id rule), `RejectBrokenText` |
| 24 | F6, F7, F11, F13, F14 | Admin accounts could buy, rent, book and save; a refund would land in a wallet they can't withdraw from | `User::tradeBan`, used by every policy and service |
| 25 | Admin | Signing in as an admin opened the student board, with a menu of student pages that led to errors | `/dashboard`, `layouts/site.blade.php` |
| 26 | Sign-up | Opening the link in the verification email said nothing about it having worked | `VerifyEmailController` |
| 27 | Errors | An expired form (419) or too many tries (429) showed a plain grey page | `resources/views/errors` |
| 28 | F1, F10 | The photo limit in `config/campustrade.php` was ignored; a copy in the code was used | `ListingRequest`, `ProposeMeetupRequest` |
| 29 | F1 | On tablets the photo filled the screen and hid the price and the buy button | `listings/show.blade.php` |

## 3. Organised
- [x] Routes in feature order, F1 to F21; every admin route in the `admin` group (`routes/web.php`)
- [x] Coupon admin moved next to the other admin controllers (`app/Http/Controllers/Admin`), and in the admin tabs
- [x] `CONTRIBUTING.md`: a table that says where every feature's controller, service, pages and tests are
- [x] One list of links for the desktop and phone menus (`layouts/site.blade.php`)
- [x] Unused starter files removed (old layout, old menu, empty dashboard page)
- [x] No queries or money maths left in the pages
- [x] `app.js` (456 lines) split: one file per part, Alpine components in `resources/js/components`
- [x] `app.css` (1,267 lines) split: one file per part of the look; the built file has the same rules as before
- [x] One `.field` style for every input instead of 17 copies
- [x] Unused code removed: `axios` (the page script is half the size), one query scope, one factory state

## 4. Checked
- [x] Every controller, service and policy read again, old and new
- [x] All automated tests pass on the updated packages: 805 unit and feature, 1 concurrency, 5 browser
- [x] A full walk through the site in a real browser as every kind of user: 144 of 144 steps pass
- [x] Every page opened on phone and desktop: no errors, no sideways scrolling
- [x] Every button pressed and every form sent empty and with nonsense, as a guest, buyer, seller, admin, suspended and unverified student
- [x] Paid once and declined once through the real SSLCommerz sandbox (test card): the order is placed, or the item goes back on sale
- [x] `composer audit` and `npm audit`: nothing open
- [x] ERD matches the database

## 5. Still to do
- [ ] On each laptop after `git pull`: `composer install`, `npm install`, `npm run build`, `php artisan migrate`
- [ ] Sign in once with a real university Google account
- [ ] Real email is not set up: with `MAIL_MAILER=log`, emails are written to `storage/logs`
- [ ] Decide as a team: SRS 205 mentions a student dashboard. Today, signing in opens the board and the menu links to everything
