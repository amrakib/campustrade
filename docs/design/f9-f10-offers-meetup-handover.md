# F9 Offers and Negotiation, F10 Meetup and Handover Code: design

Owner: Araf. Written while Araf was away, so every open choice below is my call, marked **Call**.

## What the SRS asks

- **FR-9:** buyers make offers below the listing price; sellers accept, reject or counter; offers expire after 48 hours.
  Acceptance: an offer at or above the listing price is rejected; offers expire after 48 hours.
- **FR-10:** both parties agree on a meetup time and place; the order is marked handed over only when the buyer's
  one-time code is entered. Acceptance: a wrong code is rejected; 5 wrong attempts lock confirmation.

The schema already exists: `offers`, `meetups`, `order_items.offer_id`, and the handover columns on `orders`.
`config/campustrade.php` has `offer_lifetime_hours` (48) and `handover_max_attempts` (5).

## F9 Offers

### Rules (`OfferPolicy`, re-checked in `OfferService` on the locked offer row)

| Action | Who | When |
|---|---|---|
| Make an offer | a student who is not the seller, not an admin, not suspended | the listing is an active **sale** listing; the buyer has no open or accepted offer on it |
| Accept, reject or counter | the seller | the offer is `pending` and the listing is still active |
| Accept or decline a counter | the buyer | the offer is `countered` |
| Withdraw | the buyer | the offer is `pending` or `countered` |

- **Amounts:** an offer must be above 0 and below the listing price. A counter must be above the buyer's offer and
  below the listing price.
- **Expiry:** every new offer, counter and acceptance gives the other side 48 hours (`expires_at`). The
  `offers:expire` command (every 10 minutes) marks overdue `pending`, `countered` and `accepted` offers `expired`.
  Every rule also checks `expires_at`, so an overdue offer can never be acted on in between.
- **Call: what accepting means.** The buyer gets the agreed price on that listing for 48 hours. The listing stays
  on sale for everyone; the offer is a price for this buyer, not a hold.
  - The cart and checkout use the agreed price (or the current price if the seller has since lowered it below that).
  - The order item records the price paid and its `offer_id`.
  - When the order is placed (paid), the offer becomes `used`. This is a listener on `OrderStatusChanged`, so it runs after the commit.
  - A cancelled or unpaid checkout leaves the offer `accepted` until it expires, so the buyer can try again.
- **Call: no real-time updates.** The SRS mentions real-time status updates, but that needs Laravel Reverb (F16,
  Jami's, not installed). Statuses update on the next page load. Noted as a `shortcut:` comment.

### Pages

- **Listing page** (Arnab's view gets one `@include` line; `ListingController::show` loads the buyer's offer):
  - **Buyer:** a "Make an offer" form under Add to cart, or their offer's status with its actions (accept or
    decline a counter, withdraw).
  - **Seller:** "N offers waiting" with a link to the offers page.
- **`/offers`:** Buying and Selling tabs, like `/orders`. Each offer shows the listing, the amounts, the status,
  the time left, and the actions the viewer may take.
- **Navbar:** an "Offers" link with a badge counting offers waiting on you (offers on your listings waiting for an
  answer, plus counters waiting on you as the buyer). Phones get the same link in the menu.

## F10 Meetup and handover code

### Handover code

- **Call: stored encrypted, not hashed.** The column was planned as `handover_code_hash`, but a hash can never be
  shown again, and the buyer has to see the code on the order page whenever they meet the seller. A new migration
  renames it to `handover_code` (text), and the model uses Laravel's `encrypted` cast. The code stays hidden from
  `toArray()`/JSON.
- **When:** a random 6-digit code is made when the seller confirms the order (that is when an order becomes eligible).
- **Who sees it:** only the buyer, on the order page, while the order is `confirmed`.
- **Handing over:** the seller types the buyer's code instead of pressing the old placeholder button.
  - A right code moves the order to `handed_over`. The code is then spent, because the status has moved on.
  - A wrong code adds 1 to `handover_attempts`. At 5, `handover_locked_at` is set and no more codes are accepted.
  - The attempt count is saved even though the request fails (it's written before the error is raised, outside the rollback).
- **Call: when locked.** The seller can still cancel the order, so the buyer is refunded. The page says so.

### Meetup

- **Who and when:** the buyer or the seller of a `confirmed` order proposes a place and time. The time must be in the
  future and within 14 days; the place is 3 to 150 characters.
- **Agreeing:** the other person agrees. Either can propose something else instead, which replaces the proposal and
  goes back to `proposed`.
- **Call: a meetup is not required to hand over.** The code alone confirms the handover, so a seller who delivers
  the item some other way can still finish the order.

## Not doing

- Real-time updates (needs F16 Reverb).
- Notifications (F17, Jami's). `OrderStatusChanged` already fires, and offers can get an event later.
- Haggling past one counter. The buyer accepts or declines the counter, then can make a new offer.

## Tests

- Offer rules: amount limits; who can do what; one open offer; expiry; the agreed price in the cart and checkout;
  `used` after payment.
- Handover: the buyer sees the code; wrong codes count up and lock at 5; the right code hands over; the old button is gone.
- Meetup: propose, agree, re-propose; only the parties of a confirmed order; the time limits.
