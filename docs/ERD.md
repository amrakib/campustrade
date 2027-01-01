# CampusTrade — Entity Relationship Design

Status: **proposal, awaiting approval** (step 2). Based on SRS 4.3, plus four tables the SRS list is missing
(marked **NEW**). Money is `numeric(10,2)` in BDT. All tables have `created_at` / `updated_at` unless noted.
Status "enums" are `varchar` + `CHECK` constraints in PostgreSQL, mirrored by PHP backed enums.

## 1. Overview (relationships only)

```mermaid
erDiagram
    users ||--o{ listings : sells
    categories ||--o{ listings : groups
    listings ||--o{ listing_images : "has (max 5)"
    users ||--o{ wanted_requests : posts
    categories ||--o{ wanted_requests : targets
    users ||--o{ listing_views : views
    listings ||--o{ listing_views : "viewed in"
    listings ||--o{ listing_questions : "asked about in"
    users ||--o{ listing_questions : asks

    users ||--o{ cart_items : has
    listings ||--o{ cart_items : "added as"
    users ||--o{ payments : makes
    coupons |o--o{ payments : "discounts"
    payments ||--o{ orders : "pays (one order per seller)"
    users ||--o{ orders : "buys / sells"
    orders ||--|{ order_items : contains
    listings ||--o{ order_items : "sold as"
    orders ||--|{ order_status_histories : logs
    orders ||--o| meetups : "handed over at"
    listings ||--o{ offers : receives
    users ||--o{ offers : makes
    offers |o--o| order_items : "sets price of"

    listings ||--o{ rentals : "rented as"
    users ||--o{ rentals : rents
    payments |o--o| rentals : pays
    listings ||--o{ service_slots : publishes
    service_slots ||--o{ service_bookings : "booked as"
    users ||--o{ service_bookings : books
    users ||--o{ wishlists : saves
    listings ||--o{ wishlists : "saved in"

    listings ||--o{ conversations : "discussed in"
    users ||--o{ conversations : "buyer / seller"
    conversations ||--o{ messages : contains
    users ||--o{ messages : sends
    users ||--o{ notifications : receives
    users ||--o{ reviews : "writes / receives"
    users ||--o{ reports : files
    users ||--o{ admin_actions : "performs (admin)"
    reports |o--o{ admin_actions : "resolved by"
    users ||--|| wallets : owns
    wallets ||--o{ wallet_transactions : records
    wallets ||--o{ payout_requests : requests
```

Polymorphic links (not drawable as FKs): `reviews.reviewable` → orders / rentals / service_bookings;
`reports.reportable` → listings / users; `admin_actions.target`, `wallet_transactions.source`, `notifications.notifiable`.

## 2. Listings and discovery (F1–F5, F21)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK "university domain only"
        varchar campus "code from the email domain, e.g. bracu; null for admins"
        varchar password "bcrypt"
        varchar role "student | admin"
        numeric trust_score "cached, recalculated on review (F18)"
        int reviews_count
        timestamptz suspended_at "null = active (F19)"
        varchar suspension_reason
        timestamptz email_verified_at
    }
    categories {
        bigint id PK
        varchar name
        varchar slug UK
    }
    listings {
        bigint id PK
        bigint user_id FK "seller"
        bigint category_id FK
        varchar type "sale | rent | service"
        varchar title
        text description
        varchar condition "new | like_new | good | fair | poor - null for service"
        numeric price "sale price or per-session fee - null for rent"
        numeric daily_rate "rent only"
        numeric deposit_amount "rent only"
        varchar status "active | reserved | sold | withdrawn | expired | removed"
        timestamptz reserved_until "checkout hold (F7)"
        varchar pickup_location
        timestamptz expires_at "created/renewed + 30 days (F4)"
        timestamptz expiry_reminded_at "3-day reminder sent (F4)"
        tsvector search_vector "generated from title + description, GIN (F2)"
        int views_count
    }
    listing_images {
        bigint id PK
        bigint listing_id FK
        varchar path
        smallint position "UK(listing_id, position) - CHECK 0..4 caps at 5 images"
    }
    wanted_requests {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        varchar keywords
        numeric max_price
        varchar status "open | fulfilled | closed | expired"
        timestamptz expires_at "+30 days (F3)"
    }
    listing_views {
        bigint id PK
        bigint user_id FK "UK(user_id, listing_id)"
        bigint listing_id FK
        int view_count
        timestamptz last_viewed_at
    }
    listing_questions {
        bigint id PK "F21, added during development"
        bigint listing_id FK
        bigint asker_id FK "users"
        text body "3..500 characters"
        text answer "the seller's one answer, nullable"
        timestamptz answered_at "CHECK set exactly when answer is"
    }
    users ||--o{ listings : sells
    categories ||--o{ listings : groups
    listings ||--o{ listing_images : has
    users ||--o{ wanted_requests : posts
    categories ||--o{ wanted_requests : targets
    users ||--o{ listing_views : views
    listings ||--o{ listing_views : "viewed in"
    listings ||--o{ listing_questions : "asked about in"
    users ||--o{ listing_questions : asks
```

## 3. Buying flow (F6–F10)

```mermaid
erDiagram
    cart_items {
        bigint id PK
        bigint user_id FK "UK(user_id, listing_id)"
        bigint listing_id FK "sale listings only"
    }
    payments {
        bigint id PK
        bigint user_id FK "payer"
        varchar purpose "checkout | rental | service"
        varchar tran_id UK "SSLCommerz transaction id"
        varchar val_id "SSLCommerz validation id"
        numeric subtotal
        bigint coupon_id FK "nullable (F15)"
        numeric discount_amount
        numeric amount "subtotal - discount"
        varchar status "initiated | paid | failed | cancelled | expired"
        timestamptz expires_at "hold window, +15 min (F7)"
        timestamptz paid_at
        jsonb gateway_payload "raw IPN / validation response"
    }
    orders {
        bigint id PK
        varchar number UK "e.g. CT-2026-000123"
        bigint payment_id FK
        bigint buyer_id FK
        bigint seller_id FK
        varchar status "pending_payment | placed | confirmed | handed_over | completed | cancelled"
        numeric subtotal
        numeric commission_amount "snapshot of platform cut (F20)"
        text handover_code "one-time code, encrypted so the buyer can see it (F10)"
        smallint handover_attempts "locks at 5"
        timestamptz handover_locked_at
        timestamptz handed_over_at "starts the 24 h auto-complete window"
        timestamptz completed_at
        timestamptz cancelled_at
        varchar cancellation_reason
    }
    order_items {
        bigint id PK
        bigint order_id FK "UK(order_id, listing_id)"
        bigint listing_id FK
        bigint offer_id FK "nullable, accepted offer (F9)"
        varchar title "snapshot"
        numeric price "snapshot: listing price or offer amount"
    }
    order_status_histories {
        bigint id PK
        bigint order_id FK "NEW table (F8)"
        varchar from_status
        varchar to_status
        bigint changed_by FK "nullable = system"
        varchar note
        timestamptz created_at
    }
    offers {
        bigint id PK
        bigint listing_id FK
        bigint buyer_id FK
        numeric amount "must be below listing price"
        numeric counter_amount "seller counter, nullable"
        varchar status "pending | countered | accepted | rejected | expired | withdrawn | used"
        timestamptz expires_at "+48 h (F9)"
        timestamptz responded_at
    }
    meetups {
        bigint id PK
        bigint order_id FK "UK, one meetup per order"
        bigint proposed_by FK
        varchar location
        timestamptz scheduled_at
        varchar status "proposed | agreed | cancelled"
        timestamptz agreed_at
    }
    payments ||--o{ orders : pays
    orders ||--|{ order_items : contains
    orders ||--|{ order_status_histories : logs
    orders ||--o| meetups : "handed over at"
    offers |o--o| order_items : "sets price of"
```

## 4. Rentals, services and promotions (F11–F15)

```mermaid
erDiagram
    rentals {
        bigint id PK
        bigint listing_id FK "rent listings only"
        bigint renter_id FK
        bigint payment_id FK
        date start_date
        date end_date "CHECK end_date >= start_date"
        daterange period "generated: daterange(start, end, '[]') - EXCLUDE gist (F11)"
        numeric daily_rate "snapshot"
        numeric rental_amount "daily_rate x days"
        numeric deposit_amount "snapshot"
        varchar status "pending_payment | confirmed | active | returned | cancelled"
        timestamptz picked_up_at
        timestamptz returned_at
        smallint late_days "F12"
        numeric late_fee "daily_rate x late_days"
        numeric damage_fee
        text damage_notes
        numeric deposit_refund "deposit - fees, floor 0"
        timestamptz settled_at
    }
    service_slots {
        bigint id PK
        bigint listing_id FK "service listings only"
        smallint day_of_week "0-6, UK(listing_id, day_of_week, start_time)"
        time start_time
        time end_time "CHECK end_time > start_time"
        boolean is_active
    }
    service_bookings {
        bigint id PK
        bigint service_slot_id FK
        bigint student_id FK
        bigint payment_id FK "nullable"
        date session_date "partial UK(slot, date) WHERE status != cancelled (F13)"
        timestamptz starts_at "no cancel within 2 h"
        numeric price "snapshot"
        varchar status "booked | completed | cancelled | no_show"
        varchar meeting_url "optional online session"
        timestamptz cancelled_at
    }
    wishlists {
        bigint id PK
        bigint user_id FK "UK(user_id, listing_id)"
        bigint listing_id FK
    }
    coupons {
        bigint id PK
        varchar code UK "stored uppercase"
        varchar discount_type "percent | fixed"
        numeric discount_value
        numeric max_discount "cap for percent, nullable"
        numeric min_order_amount
        timestamptz starts_at
        timestamptz ends_at
        int usage_limit "nullable = unlimited"
        int used_count "incremented under row lock"
        boolean is_active
        bigint created_by FK "admin"
    }
    service_slots ||--o{ service_bookings : "booked as"
```

## 5. Trust, communication and payouts (F16–F20)

```mermaid
erDiagram
    conversations {
        bigint id PK
        bigint listing_id FK "UK(listing_id, buyer_id)"
        bigint buyer_id FK
        bigint seller_id FK
        timestamptz last_message_at
    }
    messages {
        bigint id PK
        bigint conversation_id FK "index(conversation_id, created_at)"
        bigint sender_id FK
        text body
        timestamptz read_at
    }
    notifications {
        uuid id PK "Laravel database notifications"
        varchar type
        varchar notifiable_type
        bigint notifiable_id
        jsonb data "e.g. old_price, new_price (F14)"
        timestamptz read_at "F17 read/unread"
    }
    reviews {
        bigint id PK
        bigint reviewer_id FK
        bigint seller_id FK "reviewee"
        varchar reviewable_type "order | rental | service_booking"
        bigint reviewable_id "UK(reviewable_type, reviewable_id, reviewer_id)"
        smallint rating "CHECK 1..5"
        text comment
    }
    reports {
        bigint id PK
        bigint reporter_id FK
        varchar reportable_type "listing | user"
        bigint reportable_id
        varchar reason "scam | prohibited | offensive | spam | other"
        text details
        varchar status "open | dismissed | actioned"
        bigint resolved_by FK "admin"
        timestamptz resolved_at
    }
    admin_actions {
        bigint id PK
        bigint admin_id FK "NEW table, append-only audit log (F19)"
        bigint report_id FK "nullable"
        varchar action "dismiss | warn | remove_listing | suspend | unsuspend | approve_payout | reject_payout"
        varchar target_type
        bigint target_id
        text note
        timestamptz created_at
    }
    wallets {
        bigint id PK
        bigint user_id FK "UK"
        numeric balance "CHECK balance >= 0"
    }
    wallet_transactions {
        bigint id PK
        bigint wallet_id FK "NEW table, ledger (F20)"
        varchar type "sale_credit | rental_credit | service_credit | deposit_refund | refund | payout | adjustment"
        numeric amount "signed"
        numeric balance_after
        varchar source_type
        bigint source_id
        varchar description
        timestamptz created_at
    }
    payout_requests {
        bigint id PK
        bigint wallet_id FK
        numeric amount "CHECK amount > 0"
        varchar status "pending | approved | rejected"
        varchar method "bkash | nagad | bank"
        varchar account_number
        bigint reviewed_by FK "admin"
        timestamptz reviewed_at
        text note
    }
    conversations ||--o{ messages : contains
    reports |o--o{ admin_actions : "resolved by"
    wallets ||--o{ wallet_transactions : records
    wallets ||--o{ payout_requests : requests
```

## 6. Table → feature map

| Table | Features | Table | Features |
|---|---|---|---|
| users | auth, F18 (trust score), F19 (suspension) | rentals | F11, F12 |
| categories | F1, F2, F3, F5 | service_slots | F13 |
| listings | F1, F2, F4, F5, F7, F9, F11, F13 | service_bookings | F13 |
| listing_images | F1 | wishlists | F14 |
| wanted_requests | F3 | coupons | F15 |
| listing_views **NEW** | F5 | conversations | F16 |
| cart_items | F6 | messages | F16 |
| payments | F7, F11, F13, F15 | notifications | F17 (+ F3, F4, F14 alerts) |
| orders | F7, F8, F10 | reviews | F18 |
| order_items | F7, F8, F9 | reports | F19 |
| order_status_histories **NEW** | F8 | admin_actions **NEW** | F19, F20 |
| offers | F9 | wallets | F20 |
| meetups | F10 | wallet_transactions **NEW** | F20, F8/F11/F13 (refunds), F12 (deposit refund) |
| listing_questions **NEW** | F21 | payout_requests | F20 |

Laravel's own tables (`password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`) already exist.

## 7. Where PostgreSQL enforces the critical rules

### F11: exclusion constraint on rentals
```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;   -- trusted extension, no superuser needed on PG 13+
ALTER TABLE rentals
  ADD COLUMN period daterange GENERATED ALWAYS AS (
      CASE WHEN end_date >= start_date THEN daterange(start_date, end_date, '[]') END
  ) STORED,                                  -- NULL for an invalid range, so the CHECK below reports it
  ADD CONSTRAINT rentals_no_overlap
      EXCLUDE USING gist (listing_id WITH =, period WITH &&)
      WHERE (status NOT IN ('cancelled', 'returned'));
```
Two overlapping rentals of the same listing that are still booked or out are impossible even under concurrent requests.
`RentalBookingService` runs in a transaction and turns SQLSTATE `23P01` into a validation error.
Unpaid `pending_payment` rentals are cancelled after 15 minutes, which frees the dates.

### F7: row locking at checkout
`CheckoutService`, inside `DB::transaction()`:
1. `SELECT … FROM listings WHERE id IN (…) ORDER BY id FOR UPDATE` (fixed order avoids deadlocks).
2. Re-check each row: `status = 'active'`, not the buyer's own listing.
3. Set `status = 'reserved'`, `reserved_until = now() + 15 min`; create the `payment` (initiated) and one
   `order` per seller (`pending_payment`) with `order_items`.
4. If a coupon is used: `SELECT … FROM coupons WHERE id = ? FOR UPDATE`, re-validate, `used_count + 1`.

A second buyer blocks at step 1 and then sees `reserved`, so they're rejected.
The payment callback (success or IPN) locks the `payments` row `FOR UPDATE` and is idempotent.
On success, orders become `placed` and listings `sold`. On failure, or when a scheduled job sees
`reserved_until` has passed, orders are cancelled and listings go back to `active`.

### Other transactional and locking points (NFR-2)
- Wallet credit, payout approval and deposit refund: `SELECT … FROM wallets … FOR UPDATE`, insert
  a `wallet_transactions` row and update `balance`. `CHECK (balance >= 0)` is the database backstop.
- Service booking: partial unique index `(service_slot_id, session_date) WHERE status <> 'cancelled'`.

### Key indexes
- `listings`: GIN on `search_vector`; `(status, category_id)`; `(status, price)`; `user_id`;
  partial `(expires_at) WHERE status = 'active'` for the expiry job.
- `offers (status, expires_at)`, `payments (status, expires_at)`, `wanted_requests (status, category_id)`.
- `messages (conversation_id, created_at)`, `notifications (notifiable_type, notifiable_id, read_at)`.
- Every foreign key column gets an index.

## 8. Decisions (approved 2026-11-20)

- **Order completion:** `handed_over → completed` when the buyer confirms receipt, or automatically
  24 h after handover. The seller's wallet is credited (price − commission) at completion.
- **Payments:** rentals and paid service bookings go through SSLCommerz sandbox via `payments`
  (`purpose` = rental / service).
- **Rental deposit refund:** credited to the renter's wallet (`wallet_transactions.type = deposit_refund`).
  The owner is credited rental amount + late/damage fees − commission at settlement.
- **Trust score:** Bayesian average `(C·m + Σ ratings) / (C + n)` with prior mean m = 3.5 and weight C = 5,
  over buyer→seller reviews of orders, rentals and service bookings. Range 0–5, two decimals.
- **Listings are single-unit**, typed `sale | rent | service`.
- **Rental days are inclusive** (`days = end − start + 1`).
- **Coupons** apply to the whole checkout; the platform absorbs the discount. Only a global usage limit.
- **Commission** 5 % (config `campustrade.commission_rate`), snapshotted on each order.
- **Allowed email domains** come from config (`CAMPUSTRADE_EMAIL_DOMAINS`, `domain=campus` pairs). A user's `campus` code is worked out from their email and kept in step whenever it changes.
