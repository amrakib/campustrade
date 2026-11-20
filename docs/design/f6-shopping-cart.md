# F6 Shopping Cart: design

Owner: G.M. Araf Mahfuz Rakib. Sprint 1. SRS FR-6 and the F6 acceptance criteria.

## Intent

A signed-in student collects items to buy into one cart, sees the total update immediately, and later checks out (F7, Sprint 2). The cart is the input to checkout, so it must already think in **one group per seller** (F7 creates one order per seller).

## Goals

- Add an available item to the cart, and remove it again.
- Reject the student's own items, and anything sold, reserved, withdrawn, expired or removed, with a clear reason.
- Recalculate the total on the server after every change, with no page reload.
- Cart page grouped by seller, with a subtotal per seller and a grand total.
- A cart count in the navbar that updates when items are added or removed.

## Non-goals

- Checkout and payment (F7), offers (F9), coupons (F15).
- Quantities: every listing is a single item.
- Rent and service listings: those are booked by dates (F11) or time slots (F13), not bought.
- A guest cart: guests are asked to log in.
- Listing detail pages (Arnab's F1). The add button is a reusable component he can drop in.

## Anti-goals

- A total shown in the browser that differs from what the server would charge.
- Silently dropping an item that became unavailable. It must stay visible, flagged, and excluded from the total.

## Approaches considered

1. **Server-rendered fragments swapped in place (chosen).** Forms POST or DELETE as normal. Laravel validates, updates the cart, recalculates and returns the updated HTML fragment, which the page swaps in. Without JavaScript the same forms do normal redirects. This is pure MVC, keeps one source of truth for totals, and matches the landing-page filtering.
2. **JSON API with totals computed in Alpine.** Rejected: it puts the totals logic in two places and leans against the pure-MVC constraint.
3. **Plain form posts with full reloads.** Rejected: I don't want full reloads.

## Design

**Rules (in `App\Services\CartService`):**
- `add(user, listing)` is refused when:
  - the user is suspended
  - the listing isn't a sale listing
  - the listing isn't `active`
  - the listing is the user's own

  Each refusal has its own message. Adding an item already in the cart is a no-op that succeeds.
- `remove(user, cartItem)` deletes the item.
- `summary(user)` returns the items grouped by seller, each flagged available or not, with per-seller subtotals and a grand total of available items only. Money is summed as decimals (strings or bcmath), never floats.

**MVC**
- Routes (auth):
  - `GET /cart` → `cart.index`
  - `POST /cart` → `cart.store` (with `listing_id`)
  - `DELETE /cart/{cartItem}` → `cart.destroy`
- `AddToCartRequest` validates that `listing_id` exists. Business refusals come from the service as validation errors on `listing_id`.
- `CartItemPolicy::delete`: only the owner can remove their cart row.
- `CartController`:
  - A request with the header `X-Fragment` gets the updated fragment back: the add button plus the navbar count, or the cart summary.
  - Otherwise it redirects back with a flash message.
- The navbar cart count comes from a view composer on the site layout.

**UI** (Rickshaw Enamel world):
- `<x-add-to-cart :listing>` has these states:
  - **Add to cart:** the normal button.
  - **In cart:** with a tick and a link to the cart.
  - **Your listing:** disabled.
  - **Sold or Reserved:** hatched, disabled.
  - **Guest:** "Log in to buy", linking to the login page.

  It appears on sale plates on the landing board.
- **Navbar:** a cart icon with a count badge for signed-in users. The badge pops when the count changes.
- **Cart page** (`/cart`):
  - one plate per seller, holding that seller's items, with a remove button on each and the seller's subtotal
  - unavailable items flagged with tape or a stamp and left out of the total
  - a total panel with a disabled "Checkout" button and a note that checkout is coming next
  - an empty state with a link to browse
  - loading states while a request is in flight
  - fully responsive
- **Motion:** a removed item collapses out, and the total updates with a brief highlight. Reduced motion is respected.

**Tests (Pest):**
- the own item, a sold item, a reserved item and a rent listing are all rejected
- adding the same item twice keeps one row
- remove works, and another user can't remove your item
- the total recalculates after add and after remove, and excludes unavailable items
- guests are redirected to login
- a suspended user is refused
- fragment responses return only the fragment

## Left to the builder

Exact copy, icon drawing, the badge animation timing, and file organisation of the partials.
