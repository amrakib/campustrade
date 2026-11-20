# Product


## Platform

web

## Users

University students, from any university, using one account in two roles:

- **Buyers / renters**: looking for affordable second-hand items (textbooks, calculators, electronics, furniture), short-term rentals (cameras, tents, projectors) or peer services (tutoring, small repairs), usually on a phone between classes.
- **Sellers / providers**: students clearing out items at semester end, renting out gear they rarely use, or offering skills for a fee.

Mostly non-technical; they need a simple, fast, trustworthy interface (SRS 2.3).

Secondary: **administrators** who moderate reports, suspend users, manage coupons and approve payouts.

The landing page is seen by both real student visitors deciding whether to join and by faculty in the CSE470 course demo and demo video.

## Product Purpose

Give students one safe place to buy, sell, rent and book services on campus, replacing scattered social-media trading groups that have no search, no secure payment and no way to judge who is trustworthy (SRS 1.1). Success: students find what they need quickly, transactions complete without double-selling or no-shows, and sellers build a visible reputation.

## Positioning

A marketplace scoped to verified university students, with safety built into the transaction itself rather than left to chat threads:

- items are reserved during payment, so two buyers can never pay for the same item;
- a one-time handover code confirms that a campus meetup actually happened;
- rentals have a deposit and are guaranteed not to be double-booked;
- every seller carries a trust score computed from real completed transactions.

## Operating Context

- Trades end in an in-person campus meetup (no delivery). Pickup spots are campus places: gates, libraries, halls, departments, cafeterias.
- Payments run through SSLCommerz in sandbox mode only; no real money moves.
- Prices are in Bangladeshi Taka (BDT, ৳).
- Built as a CSE470 Software Engineering course project by a team of four over four one-week sprints; demonstrated live and in a demo video.

## Capabilities and Constraints

Twenty features (SRS 2.2), F1–F20: listing management, search/filter/sort, wanted requests, listing expiry and renewal, recommendations, shopping cart, checkout and payment, order lifecycle tracking, offers and negotiation, meetup and handover code, rental booking, rental return and deposit, service slot booking, wishlist and price alerts, coupons, real-time messaging, notification center, reviews and trust score, report and moderation, seller wallet and payouts.

- Server-rendered Laravel 12 MVC with Blade, Tailwind CSS, daisyUI and Alpine.js; no React, Vue, Inertia or separate frontend.
- Responsive and usable on phones; separate student and admin dashboards.
- Guests can browse listings; an account (university email) is required to buy, sell, rent, book, offer or message.
- Terminology: *listing* (an item or service offered), *handover code*, *trust score*, *wanted request*.
- Out of scope: physical delivery, a native mobile app, real-money transactions.
- **Undecided:** how sign-up verifies a university email across many universities (the current config lists allowed domains).

## Brand Commitments

- Name: **CampusTrade**.
- University-neutral. Do not name or use the branding of any specific university (including BRAC University) on public pages.
- No official university affiliation may be implied.

## Evidence on Hand

- No real users, reviews, testimonials, transaction counts or press exist. Never invent user numbers, ratings, testimonials or "trusted by" claims.
- Real product content available: seeded demo listings (titles, prices, categories, campus pickup spots) in `database/seeders/DemoSeeder.php`, and the requirements in `docs/SRS.md`.

## Product Principles

1. **Safety is a mechanism, not a promise.** Show how reservations, handover codes, deposits and trust scores protect people; don't just say "safe".
2. **Phone-first and fast.** Most use happens on a phone between classes; every flow should be completable in a few taps.
3. **Honest by default.** Real listings, real states, clear reasons when something is rejected; no fabricated social proof.
4. **One account, every role.** The same student buys, sells, rents and offers services without switching modes.

## Accessibility & Inclusion

Clear field-level error messages on every form (SRS NFR-4). Prices and text must stay legible on low-end phones and in bright outdoor light.
