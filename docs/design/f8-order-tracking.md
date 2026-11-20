# F8 Order History and Tracking: design

Owner: G.M. Araf Mahfuz Rakib. Sprint 2. SRS FR-8 and the F8 acceptance criteria.

## Intent

Buyers and sellers can see every order they are part of, follow it through
**Placed → Confirmed → Handed over → Completed**, or **Cancelled**, and see the date and time of every
change. Invalid changes are refused.

F7 already creates the orders (one per seller, `placed` once paid). F8 adds the pages and the actions
that move an order along.

## Goals

- **My Orders page:** one list with two tabs, **Buying** and **Selling**, newest first and paginated.
  Each row shows the order number, the other party, the items, the total and a status badge.
- **Order page:** items, total, buyer and seller, current status, available actions, and a
  **timeline** of every status change with its date and time (Asia/Dhaka) and who made it
  (buyer, seller, or "CampusTrade" for the system).
- **Actions** (rule A, chosen by the owner):

  | Who | Action | From → to |
  |---|---|---|
  | Seller | Confirm | placed → confirmed |
  | Seller | Mark handed over | confirmed → handed_over |
  | Seller | Cancel | placed or confirmed → cancelled |
  | Buyer | Cancel | placed → cancelled (only before the seller confirms) |
  | Buyer | Confirm receipt | handed_over → completed |
  | System | Auto-complete | handed_over → completed, 24 hours after handover |

- **Cancelling** a paid order puts its items back on sale (`sold` → `active`) and shows
  "Refund due: Tk X" on the order. The cancel form takes an optional reason (up to 200 characters),
  which is stored as the cancellation note.
- **Auto-complete:** a scheduled command completes orders handed over more than
  `campustrade.order_auto_complete_hours` (24) hours ago.
- **Navigation:** an "Orders" link in the navbar for signed-in users. The F7 result page links each
  order number to its order page.

## Non-goals

- **The handover code (F10, Sprint 4).** "Mark handed over" is a plain seller button for now; F10
  replaces it with the buyer's one-time code.
- **Paying refunds.** A refund is shown as due, not paid out. That is F20 (wallet) or the optional
  dispute feature.
- **Notifications (F17), reviews (F18), meetups (F10), crediting the seller's wallet (F20).**

## Anti-goals

- An order skipping a step or moving backwards (e.g. completed → cancelled).
- A cancelled order whose items stay `sold` forever.
- A seller completing an order on the buyer's behalf, or a buyer confirming their own order.
- Anyone seeing an order they are not part of.
- A buyer cancelling after the seller has confirmed.

## Constraints

- Status changes only through `Order::transitionTo()`, which already refuses invalid moves and writes
  the timestamped history row.
- Every action runs in `DB::transaction()` with the order row locked `FOR UPDATE`. A cancel also locks
  its listings with `Listing::lockForCheckout()` after the order: payment-side rows first, then
  listings, as CONTRIBUTING.md requires.
- Thin controllers, Form Requests, an `OrderPolicy`, logic in a service. No new packages.

## Approach

One sensible way, following F7's structure:

- `App\Services\OrderService` with `confirm(Order, User)`, `markHandedOver(Order, User)`,
  `cancel(Order, User, ?string $reason)`, `completeByBuyer(Order, User)` and `autoComplete(): int`.
- `App\Policies\OrderPolicy` with `view`, `confirm`, `handOver`, `cancel` and `complete`, which decide
  who may do what in which status.
- `OrderController` (`index`, `show`) and `OrderActionController` (one POST route per action).
- An `orders:auto-complete` command, scheduled every ten minutes `withoutOverlapping()`.

Alternatives rejected:
- A state-machine package duplicates `transitionTo()` and needs team approval.
- Logic in controllers breaks the project's MVC rules.

**Race:** if the buyer cancels at the moment the seller confirms, the row lock makes one go first.
The second then fails in `transitionTo()` (`InvalidOrderTransition`) and gets the message
"This order changed while you were looking at it." with the page reloaded.

## Routes

| Method and path | Name | Who |
|---|---|---|
| `GET /orders?tab=buying\|selling` | `orders.index` | signed in |
| `GET /orders/{order:number}` | `orders.show` | buyer or seller |
| `POST /orders/{order:number}/confirm` | `orders.confirm` | seller |
| `POST /orders/{order:number}/hand-over` | `orders.hand-over` | seller |
| `POST /orders/{order:number}/cancel` | `orders.cancel` | buyer or seller (per the table) |
| `POST /orders/{order:number}/complete` | `orders.complete` | buyer |

`pending_payment` orders (checkout still open) are not listed and cannot be acted on. Their page
redirects the buyer to the F7 result page and returns 404 to the seller.

## Calls I made (for review)

- **Listing.** Orders still `pending_payment` are hidden from My Orders; they show up once paid.
- **"Refund due"** is derived (cancelled order, paid payment), so no new column.
- **History actor.** It is the user who made the change; the system's auto-complete shows as "CampusTrade".
- **Run interval.** Auto-complete runs every ten minutes; up to ten minutes late is fine for a 24-hour rule.
- **Cancel reason.** It is optional and stored in `cancellation_reason` (the existing column).
  Without one, it reads "Cancelled by the buyer" / "Cancelled by the seller".
- **Event for teammates.** After each committed status change the service fires one Laravel event,
  `OrderStatusChanged(Order $order, OrderStatus $from)`, so F17 notifications and F20 wallet credit can
  listen without editing F8 code. Nothing listens yet.

## Tests

- **Policy matrix.** Each actor and status combination for each action is allowed or refused,
  e.g. a buyer cannot cancel a confirmed order and a seller cannot confirm receipt.
- **Service.**
  - Each action moves the status and writes a history row with the actor.
  - Cancel puts the items back to `active` and records the note.
  - A stale action (already moved) is refused with the friendly message.
- **Auto-complete.** It completes only handed-over orders older than 24 hours (time travel) and leaves
  newer ones.
- **HTTP.**
  - The pages list only the user's own orders, in the right tab.
  - Another user gets a 403.
  - Each action route changes the order and redirects back with a status message.
  - The timeline shows every change with its time.
- **The event** fires once per change, after commit.

## Left to the builder

Exact Blade layout within the design system (plates, badges, the timeline style), the copy of status
messages, pagination size (reuse 10), and how the badges colour each status.
