# F1 Listing Management: design

Owner: Arnab Banik. Sprint 1. SRS FR-1 and the F1 acceptance criteria.

## Intent

Students post what they want to sell, rent out or offer as a service, and manage it afterwards:
edit, withdraw, put back on sale, mark sold, or delete. Every listing has 1 to 5 photos and, for
items, a condition grade. Buyers get a page for each listing.

F6–F8 already sell listings; F11 and F13 rent and book them. F1 is where listings come from.

## Goals

- **Post a listing** (`/listings/create`) for all three types, with the fields each type needs:

  | Type | Required |
  |---|---|
  | For sale | price, condition, pickup spot |
  | For rent | daily rate, deposit, condition, pickup spot |
  | Service | price per session (pickup spot optional, condition not asked) |

  Every listing needs a title, a description, a category and **at least one photo** (SRS
  acceptance: "A listing cannot be published without title, price and an image"). It goes live as
  `active` with `expires_at` = now + `campustrade.listing_lifetime_days` (30).
- **Listing page** (`/listings/{id}`), public: photo gallery, price, type, condition, category,
  pickup spot, seller and trust score, description. Buyers get the F6 Add to cart button; the owner
  gets the management actions instead. Reserved listings carry the hazard tape and sold ones the
  stamp. Withdrawn, expired and removed listings are visible to their owner only.
- **My listings** (`/my-listings`): the seller's own board, using the same plate buyers see with its
  state painted on (tape, stamp, hatching), newest first. Filter chips with counts: All, On sale,
  Reserved, Sold, Hidden (withdrawn, expired or removed).
- **Edit** (`/listings/{id}/edit`): change the details and photos (remove some, add new ones,
  1 to 5 in total). The type is fixed once posted.
- **Photo order and framing** (added after the first review): the seller drags photos into order
  (or uses Make cover); the first is the cover. Each photo is framed on the preview card itself:
  step through photos with ‹ ›, drag to position (arrow keys work too), zoom 100–300% with a slider.
  Saved as `focus_x` / `focus_y` (CSS `object-position` percentages) and `zoom` (new migration
  `2026_11_26_100000`), rendered by `ListingImage::cropStyle()` everywhere the photo is cropped:
  the board, the listing page, My listings and the cart.
- **Live preview**: beside the form, the card exactly as the board will show it, updating as the
  seller types, frames and zooms.
- **Amounts** are shown and typed with thousands commas (1,200); the server strips them before validating.
- **Actions**, all by the owner only:

  | Action | From → to |
  |---|---|
  | Withdraw | active → withdrawn |
  | Put back on sale | withdrawn → active (expiry restarts at 30 days) |
  | Mark sold (sold outside CampusTrade) | active → sold |
  | Delete | active, withdrawn or expired, never ordered or rented → row and photos gone |

- **Links in:** listing titles on the board open the listing page; the navbar gets "My listings".

## Non-goals

- Search, filters and sorting beyond what the board already has (F2, Sprint 2).
- Expiry job, reminders and renewing expired listings (F4, Sprint 3).
- Recording views and "similar items" (F5, Sprint 4).
- Rental booking and service slots on the listing page (F11, F13: Ankon). The page leaves room for them.
- Admin moderation (F19: Jami).

## Anti-goals

- Editing, withdrawing or marking sold a listing that is `reserved` (a buyer is paying) or `sold`.
- Deleting a listing that has an active order, or any order or rental history (the rows keep
  their listing: `restrictOnDelete`). Those are withdrawn instead.
- A suspended student or an admin posting listings; anyone changing a listing that is not theirs.
- A listing with no photo, more than 5 photos, or fields that don't match its type.
- Photo files left behind in storage after a photo or listing is deleted.

## Constraints

- Thin controllers, Form Requests, a `ListingPolicy`, logic in `ListingService`. No new packages.
- Every change runs in `DB::transaction()`, locks the listing row (`Listing::lockForCheckout([$id])`,
  the same lock checkout takes) and re-checks the policy on the locked row, so a checkout that
  reserves the listing at the same moment wins cleanly and the seller gets "This listing changed
  while you were looking at it."
- `user_id` stays out of `$fillable`; listings are created through `$user->listings()`.
- Money stays `numeric(10,2)`; prices are whole or two-decimal Taka between 1 and 1,000,000.
- Photos go to the `public` disk under `listings/{listing_id}/`, positions 0–4 (the database
  already caps it at 5). Files are deleted only after the transaction commits.
- UI follows `DESIGN.md` "Operate Surfaces": plates, painted buttons (`btn-rani` primary,
  `btn-marigold` for the one most-wanted action, `btn-plate` secondary), sign-paint only on the page
  title, tape and stamp for state, field-level errors with the existing `<x-input-error>`.

## Approach

One sensible way, following F6–F8:

- `App\Policies\ListingPolicy`: `view`, `create`, `update`, `withdraw`, `republish`, `markSold`, `delete`.
- `App\Services\ListingService`: `create`, `update`, `withdraw`, `republish`, `markSold`, `delete`.
- `App\Exceptions\ListingChanged` (stale page or double click) and `ListingRefusal` (delete blocked by history).
- `ListingController` (`mine`, `create`, `store`, `show`, `edit`, `update`, `destroy`) and
  `ListingActionController` (`withdraw`, `republish`, `markSold`).
- `StoreListingRequest` / `UpdateListingRequest` with rules that depend on the type.

**Photos in the browser:** PHP allows 2 MB per file and 8 MB per form, while phone photos are often
3–8 MB. A small Alpine component previews the chosen photos and shrinks each one to at most 1600 px
(JPEG) before upload, so five photos fit comfortably. Without JavaScript the form still works and
the server reports any photo over 2 MB.

Rejected: an image-processing package (needs team approval); raising PHP limits (machine config,
not in the repo).

## Routes

| Method and path | Name | Who |
|---|---|---|
| `GET /my-listings` | `listings.mine` | signed in |
| `GET /listings/create` | `listings.create` | students who aren't suspended |
| `POST /listings` | `listings.store` | same |
| `GET /listings/{listing}` | `listings.show` | anyone (owner only for withdrawn/expired/removed) |
| `GET /listings/{listing}/edit` | `listings.edit` | owner, while active, withdrawn or expired |
| `PUT /listings/{listing}` | `listings.update` | same |
| `POST /listings/{listing}/withdraw` | `listings.withdraw` | owner, active |
| `POST /listings/{listing}/republish` | `listings.republish` | owner, withdrawn |
| `POST /listings/{listing}/mark-sold` | `listings.mark-sold` | owner, active |
| `DELETE /listings/{listing}` | `listings.destroy` | owner, see Delete above |

## Calls I made (for review)

- **All three types** in one form, so F11 and F13 have listings to book.
- **Put back on sale** for withdrawn listings, so withdrawing isn't a dead end. Renewing *expired*
  listings stays with F4.
- **Pickup spot** is required for items (trades end at a campus meetup) and optional for services.
- **Type is fixed** after posting: rentals and slots hang off rent and service listings.
- **The first photo is the cover.** Kept photos stay in order and new ones are added after them.

## Tests

- **Policy matrix:** owner vs other student vs admin vs suspended, across every status.
- **Service:** create stores the row, photos and expiry; update replaces photos within 1–5 and
  deletes removed files; each action moves the status; a stale action is refused; delete is
  refused with an active order or any order/rental history and removes files otherwise.
- **HTTP:** validation per type (missing price, rent without deposit, no photo, 6 photos, too-large
  photo), guests redirected to login, other users get 403, the listing page hides withdrawn
  listings from others, My listings shows only your own.
- **Board:** listing titles link to the listing page.

## Left to the builder

Exact layout within the design system, copy of messages, page size of My listings (12).
