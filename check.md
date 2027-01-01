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

## 3. Organised
- [x] Routes in feature order, F1 to F21; every admin route in the `admin` group (`routes/web.php`)
- [x] Coupon admin moved next to the other admin controllers (`app/Http/Controllers/Admin`)
- [ ] "Already built" table in `CONTRIBUTING.md` covers every feature

## 4. Still to do
- [ ] Second look at the older code (F1 to F10, F16, F17, F21)
- [ ] Small ones: report form with a broken link, account deletion while suspended, npm audit
- [ ] Every page in a browser, phone and desktop: new pages first (services, rentals, wishlist, coupons, wallet, reviews, reports, admin)
- [ ] Navigation: links to every page on desktop and phone; Coupons in the admin tabs
- [ ] Full browser run through F11 to F15 and F18 to F20
- [ ] ERD and class diagram match the code
- [ ] Before the demo: run `php artisan migrate` on each laptop
