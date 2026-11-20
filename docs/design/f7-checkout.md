# F7 Checkout and Payment: design

Owner: G.M. Araf Mahfuz Rakib. Sprint 2. SRS FR-7 and the F7 acceptance criteria.

## Intent

A signed-in student pays for everything available in their cart in one SSLCommerz (sandbox) payment. While they pay, the items are held for them, so **two buyers can never pay for the same item**. If the payment fails, is cancelled, or isn't finished within **15 minutes**, the items go back on the board automatically.

The payment creates **one order per seller**, because each seller is a separate meetup and handover (F8 and F10 build on those orders).

## Goals

- A checkout review page: the items that will be bought, grouped by seller, the total, and the 15-minute hold explained.
- One payment for the whole cart, with one order per seller (status `pending_payment`) and order items with the title and price at the moment of purchase.
- Lock and reserve the items in one database transaction (`Listing::lockForCheckout`, SELECT … FOR UPDATE in id order).
- Hand the buyer to the payment page, then handle the result:
  - **success:** confirmed with SSLCommerz's validation API; orders become `placed`, listings `sold`;
  - **fail or cancel:** orders `cancelled`, listings back to `active`.
- Release unfinished payments after 15 minutes: a scheduled command, plus the same release run at the start of every checkout.
- A result page after payment: "Order placed" with the order numbers, or "Payment didn't go through" with a way back.
- Works today without SSLCommerz credentials (stand-in gateway), and with the real sandbox once credentials are in `.env`.

## Non-goals

- My Orders / My Sales pages, seller confirm and cancel buttons (F8, next).
- Coupons (F15, Ankon): `coupon_id` stays null and `discount_amount` stays 0.
- Wallet credit and commission payout (F20, Jami). The commission is only snapshotted on each order now.
- Notifications (F17, Jami), offers (F9), meetups and handover codes (F10).
- Refunds. SSLCommerz sandbox moves no real money; a refund-due case is recorded, not paid out.
- Choosing a subset of the cart to pay for. Checkout takes everything available in the cart.

## Anti-goals

- Two buyers both charged for one item.
- An order marked placed because the browser was sent to the success URL. Success counts only after SSLCommerz's validation API confirms the transaction, the amount and the currency.
- A buyer paying a total different from the one shown on the review page.
- Items stuck as `reserved` forever.
- Credentials in any committed file.

## Constraints

- Laravel MVC: thin controllers, Form Requests, Policies, logic in services. No new Composer package.
- Every multi-step write inside `DB::transaction()`.
- Money in code as integer poisha (as in `CartService`); in the database as `numeric(10,2)`.
- SSLCommerz sandbox only. Store ID and password only in `.env`; `.env.example` gets empty keys.
- The tests never contact SSLCommerz (`Http::fake`).

## Approaches considered

| | Approach | Trade-off |
|---|---|---|
| **A (chosen)** | Call SSLCommerz directly with Laravel's HTTP client, behind a small `PaymentGateway` interface with two drivers: `sslcommerz` and `fake` (a local page with Pay / Fail / Cancel). Chosen in `.env` with `PAYMENT_GATEWAY`. | About 100 lines of our own gateway code. Works with no credentials or internet; one `.env` line switches to the real sandbox; a safe fallback on demo day. |
| B | The official SSLCommerz Laravel package. | New dependency (needs team approval), dated, copies its own controller and config into the app, still no way to demo without credentials. |
| C | Real gateway only; `Http::fake` only in tests. | Least code, but nothing works on the developer's PC until credentials exist. |

I chose A.

## Design

### Flow

1. **Cart → review.** The cart's Checkout button (now enabled) links to `GET /checkout`. The review page lists the available items by seller, with subtotals and the total from `CartService::summary`. Unavailable items are listed as "not included". An empty cart (or no available items) redirects to the cart with a message.
2. **Pay.** The review form posts `POST /checkout` with the listing ids it showed (`CheckoutRequest`). `CheckoutService::start(User, array $listingIds): Payment`:
   1. Runs the expiry release (below), so stale holds don't block anyone.
   2. In one transaction:
      - cancels any of this buyer's own still-open checkout payments and releases their items (a buyer who went back and pressed Pay again);
      - locks the listings (`Listing::lockForCheckout`);
      - re-checks each one: `active`, a sale listing, not the buyer's own, still in the buyer's cart.
   3. If any posted listing is no longer available: nothing is written. The buyer goes back to the review page with a message naming the items, and sees the new total before paying.
   4. Otherwise it creates:
      - the `payment`: purpose `checkout`, a unique `tran_id`, subtotal = amount, `expires_at` = now + `campustrade.checkout_hold_minutes`;
      - one `order` per seller, `pending_payment`, with the subtotal and `commission_amount` = subtotal × `commission_rate`, and a number like `CT-2026-000123` from its id;
      - `order_items` with the title and price snapshot.
      
      The listings become `reserved` with `reserved_until` = `expires_at`.
   5. After the commit, `PaymentGateway::start($payment, $buyer)` returns the URL to send the buyer to. If the gateway call fails, the payment is cancelled, the items released, and the buyer sees "The payment service didn't respond. Nothing was charged; try again."
3. **Gateway.**
   - `fake`: `GET /payments/fake/{tran_id}` (signed-in owner only). It shows the amount and three buttons, which post to the same callback routes SSLCommerz uses.
   - `sslcommerz`: the hosted payment page.
4. **Callback.** `POST /payments/sslcommerz/{success|fail|cancel}` and `POST /payments/sslcommerz/ipn`.
   - These routes are outside CSRF and outside `auth`. SSLCommerz posts from its own site, and the browser won't send our session cookie on a cross-site POST (SameSite=Lax), so they identify the payment by `tran_id` alone.
   - The routes are fully stateless: no session, no cookies, no CSRF (the web group's `StartSession`, `EncryptCookies`, `AddQueuedCookiesToResponse` and `ValidateCsrfToken` are removed). Otherwise Laravel would start a fresh, empty session on SSLCommerz's cross-site POST and send back a new session cookie, which would log the buyer out mid-checkout.
   - On the developer's PC, SSLCommerz can't reach the IPN URL (localhost isn't public). The success redirect alone completes the order; the IPN is the backstop once the app is deployed.
   - `PaymentCallbackService::handle(tranId, outcome, payload)` locks the payment row FOR UPDATE and is idempotent: only an `initiated` payment changes.
   - **Success:** the gateway's `validate()` must confirm the `val_id` with SSLCommerz, with matching `tran_id`, the exact `amount`, currency `BDT` and status `VALID`/`VALIDATED`. Then, in one transaction:
     - the payment becomes `paid` (`paid_at`, `val_id`, raw response in `gateway_payload`);
     - each order moves `pending_payment → placed` via `Order::transitionTo`;
     - the listings become `sold` with `reserved_until` null;
     - the bought listings are removed from the buyer's cart.
     
     A validation mismatch is treated as failure and logged.
   - **Fail / cancel:** the payment becomes `failed` / `cancelled`, each order is cancelled (note: "Payment failed" / "Payment cancelled"), and the listings go back to `active` with `reserved_until` null.
   - The callback answers with a 303 redirect to `GET /checkout/{tran_id}`, a normal page load that carries the session again.
5. **Result.** `GET /checkout/{tran_id}` (signed-in owner only, `PaymentPolicy`):
   - paid: "Order placed", one line per seller with the order number and items;
   - failed, cancelled or expired: "Your payment didn't go through. The items are back on the board", with a link back to the cart.

### Expiry (release within 15 minutes)

`CheckoutService::releaseExpired()` finds `initiated` payments past `expires_at`. Each one is handled in its own transaction (payment locked): status `expired`, orders cancelled with the note "Payment not completed in 15 minutes", listings back to `active`.

It runs:
- every minute through the Laravel scheduler (`checkout:release-expired` in `routes/console.php`), so a demo needs `php artisan schedule:work` running;
- at the start of every checkout, so the hold is honoured even without the scheduler.

**Late success:** SSLCommerz confirms a payment that has already expired. If every item is still `active`, it is locked and completed as a normal success. Otherwise the payment is recorded as `paid` and its orders are cancelled with "Items were sold before your payment arrived; refund due". The result page says so.

### Gateway interface

```php
interface PaymentGateway {
    public function start(Payment $payment, User $buyer): string;   // URL to send the buyer to
    public function validate(string $valId): array;                  // normalised: status, tran_id, amount, currency, raw
}
```

- `SslcommerzGateway`:
  - `POST {base}/gwprocess/v4/api.php` with `store_id`, `store_passwd`, `total_amount`, `currency=BDT`, `tran_id`, the success/fail/cancel/IPN URLs, customer fields and `shipping_method=NO`. It returns `GatewayPageURL`.
  - `validate` calls `GET {base}/validator/api/validationserverAPI.php`.
  - Base URL: `https://sandbox.sslcommerz.com`.
- `FakeGateway`: `start` returns the local fake page URL. `validate` returns VALID with the payment's own amount, so the fake page's Pay button goes through the same success path.
- Bound in `AppServiceProvider` from `config('services.sslcommerz.driver')` (`PAYMENT_GATEWAY`, default `fake`).
- New `.env.example` keys: `PAYMENT_GATEWAY=fake`, `SSLCOMMERZ_STORE_ID=`, `SSLCOMMERZ_STORE_PASSWORD=`, `SSLCOMMERZ_SANDBOX=true`.

### Pieces (MVC)

- **Controllers:**
  - `CheckoutController`: `show` (review), `store` (start), `result`;
  - `PaymentCallbackController`: success, fail, cancel, ipn;
  - `FakeGatewayController`: show (local driver only; 404 when the driver is `sslcommerz`).
- **Services:**
  - `CheckoutService` (start, releaseExpired);
  - `PaymentCallbackService`;
  - `Payments\PaymentGateway`, with `SslcommerzGateway` and `FakeGateway`.
- **Request and policy:** `CheckoutRequest` (listing ids: required array of integers), `PaymentPolicy` (view: payer only).
- **Exception:** `CheckoutRefusal`, carrying the buyer-facing message (like `CartRefusal`).
- **Command:** `checkout:release-expired`.
- **Views:** `checkout/show`, `checkout/result`, `payments/fake`, in the same world as the cart (plates, painted buttons, sign-paint title once).
- **Cart:** the Checkout button becomes a link to `/checkout` when anything is available.

### Tests (Pest, on PostgreSQL)

- Review page: shows available items and total; excludes unavailable ones; an empty cart redirects.
- Start:
  - creates one payment, one order per seller, items with snapshots and the commission;
  - reserves the listings with `reserved_until`.
- A second buyer can't check out an item reserved for the first buyer (the F7 acceptance criterion).
- A changed availability between review and pay writes nothing and returns with the message.
- Success (`Http::fake` for the sslcommerz driver, and the fake driver): orders placed, listings sold, cart emptied of them.
- An amount mismatch on validation is a failure.
- Fail and cancel release the listings and cancel the orders.
- A duplicate callback is harmless.
- Expiry releases after 15 minutes (time travel); late success with the items still free completes, and with an item gone cancels and marks the refund as due.
- Another user can't open someone's result page or fake gateway page.
- Callbacks work without a session and without a CSRF token, and set no cookie (so they cannot log the buyer out).

## Calls made by the builder (for review)

- **Missing phone number.** SSLCommerz requires a customer phone and address, but users have neither. The sandbox request sends the user's name and email, a fixed placeholder phone (`01700000000`) and "Campus" as the address. When F1/profile adds a phone, it is used instead.
- **Unavailable items.** They are skipped and shown as "not included", rather than blocking the whole checkout.
- **Going back and paying again.** This cancels the buyer's earlier open payment, instead of reusing it.
- **Cart clean-up.** Bought items leave the buyer's cart. Other buyers' cart rows show "sold" through the existing `CartItem::isAvailable`.
- **Order numbers.** `CT-{year}-{id padded to 6}`.
- **Refund-due record.** Recorded as a paid payment whose orders are all cancelled, with that note. No new column.

## Left to the builder

Exact Blade layout and copy within the design system, log messages, and how the gateway response is normalised.
