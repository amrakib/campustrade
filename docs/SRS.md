# CampusTrade — Software Requirements Specification

**"CampusTrade"**: a campus marketplace, rental and services web application

CSE470: Software Engineering

**Prepared by**

| Student ID | Name                   |
|------------|------------------------|
| 23201648   | Arnab Banik            |
| 23201417   | G.M. Araf Mahfuz Rakib |
| 23201076   | Ankon Sarker           |
| 24301262   | Mahmudul Hasan Jami    |

## 1. Introduction

### 1.1 Purpose

This SRS defines the requirements for CampusTrade, a web application built with Laravel (MVC) and PostgreSQL. It lets university students buy, sell and rent items and book peer services safely, replacing scattered social-media trading groups that have no search, no secure payment and no way to judge who is trustworthy.

### 1.2 Scope

The project covers design, development, testing and demonstration of the application for:

- **Students (buyers)** who search, buy, rent items and book services

- **Students (sellers/providers)** who list items, rent them out, offer services and receive payouts

- **Administrators** who moderate content, handle reports and approve payouts

Out of scope: physical delivery, a native mobile app, and real-money transactions (payments run in sandbox mode).

### 1.3 Definitions, Acronyms and Abbreviations

- **MVC:** Model–View–Controller

- **Listing:** an item or service offered for sale, rent or booking

- **Handover code:** a one-time code the buyer gives the seller to confirm receipt

- **Trust score:** a computed seller reputation value

- **SSLCommerz:** a Bangladeshi online payment gateway

### 1.4 References

- Laravel documentation

- PostgreSQL documentation

- SSLCommerz developer documentation

- CSE470 Project Outline and Development Guidelines

### 1.5 Overview

Section 2 describes the product and its users. Section 3 lists functional and non-functional requirements. Section 4 covers the technology stack and MVC architecture. Section 5 gives the sprint plan, and Section 6 the acceptance criteria.

## 2. Overall Description

### 2.1 Product Perspective

CampusTrade is a standalone, server-rendered web application built on Laravel's MVC architecture with a PostgreSQL database. It integrates with SSLCommerz for payments and an SMTP service for email.

### 2.2 Product Features

Login, logout and registration are supporting functions and are not counted below.

| \#  | Feature                    | Summary                                                                       |
|-----|----------------------------|-------------------------------------------------------------------------------|
| F1  | Listing Management         | Create, edit, withdraw and mark items sold, with images and condition grading |
| F2  | Search, Filter and Sort    | Full-text search with category, price and condition filters                   |
| F3  | Wanted Requests            | Students post what they need; matching new listings notify them               |
| F4  | Listing Expiry and Renewal | Listings auto-expire after 30 days with reminders and renewal                 |
| F5  | Recommendations            | Similar items and personal suggestions from viewing history                   |
| F6  | Shopping Cart              | Add available items with a live total                                         |
| F7  | Checkout and Payment       | SSLCommerz sandbox payment with item reservation                              |
| F8  | Order Lifecycle Tracking   | Enforced order status flow with full history                                  |
| F9  | Offers and Negotiation     | Offer, counter, accept or reject a price                                      |
| F10 | Meetup and Handover Code   | Schedule a campus meetup; a one-time code confirms handover                   |
| F11 | Rental Booking             | Rent items by date range with a deposit and no double-booking                 |
| F12 | Rental Return and Deposit  | Check in returns, apply late or damage fees, refund the rest                  |
| F13 | Service Slot Booking       | Tutors and repairers publish weekly slots; students book them                 |
| F14 | Wishlist and Price Alerts  | Save listings and get alerts on price drops or sale                           |
| F15 | Coupon Engine              | Discount codes with dates, limits and minimum order                           |
| F16 | Real-Time Messaging        | Live chat per listing between buyer and seller                                |
| F17 | Notification Center        | In-app and email alerts for all system events                                 |
| F18 | Reviews and Trust Score    | Post-transaction reviews feeding a computed seller score                      |
| F19 | Report and Moderation      | Users report listings or users; admins act and log actions                    |
| F20 | Seller Wallet and Payouts  | Earnings minus commission; admin-approved payouts                             |
| F21 | Listing Questions          | Public Q&A under a listing; only the seller answers (additional feature, Araf) |

### 2.3 User Classes and Characteristics

1.  **Students:** buy, sell, rent and book services from one account. Mostly non-technical, need a simple and fast interface.

2.  **Administrators:** moderate reports, suspend users, manage coupons and approve payouts. Have access to all admin pages.

### 2.4 Operating Environment

- Modern browsers (Chrome, Firefox, Edge, Safari), responsive on phones

- PHP 8.3 with Laravel on a local machine or cloud host

- PostgreSQL 16 database

### 2.5 Constraints

- Must follow MVC; MERN, Django and Flask are not allowed

- Payments in sandbox mode only

- Delivery in four one-week sprints by a team of four

### 2.6 Assumptions and Dependencies

- Users sign up with a valid university email

- SSLCommerz sandbox and the email service are available during development and demo

### 2.7 Optional Features (if time allows)

- **O1 Dispute Resolution:** buyer disputes an order with evidence; admin decides on a refund

- **O2 Seller Analytics:** charts of sales, revenue and listing views

- **O3 PDF Receipts:** downloadable receipts for orders and rentals

- **O4 Saved Search Alerts:** notify users when new listings match a saved search

- **O5 Item Swap:** two students trade listings, both confirming

- **O6 Bundle Offers:** one offer for several items from the same seller

- **O7 AI Price Suggestion:** a separate Python ML service suggests a fair price through a REST API

## 3. System Requirements

### 3.1 Functional Requirements

#### 3.1.1 Listings and Discovery (Arnab Banik)

- **FR-1 (F1):** The system shall let sellers create, edit, withdraw and mark listings sold, with up to 5 images, and block deleting a listing with an active order.

- **FR-2 (F2):** The system shall let users search listings by keyword and filter by category, price range and condition, showing only active listings.

- **FR-3 (F3):** The system shall store wanted requests and notify the requester when a new listing matches the category, keywords and maximum price.

- **FR-4 (F4):** The system shall expire listings after 30 days, remind sellers 3 days before, and allow renewal.

- **FR-5 (F5):** The system shall show similar items and personal recommendations based on category, price band and viewing history.

#### 3.1.2 Buying Flow (G.M. Araf Mahfuz Rakib)

- **FR-6 (F6):** The system shall let buyers add available items to a cart, reject their own items, and recalculate the total on every change.

- **FR-7 (F7):** The system shall reserve items during SSLCommerz payment, prevent two buyers paying for the same item, and release the item if payment fails.

- **FR-8 (F8):** The system shall move orders only through Placed → Confirmed → Handed over → Completed or Cancelled, recording each change.

- **FR-9 (F9):** The system shall let buyers make offers below the listing price, let sellers accept, reject or counter, and expire offers after 48 hours.

- **FR-10 (F10):** The system shall let both parties agree on a meetup time and place, and mark the order handed over only when the buyer's one-time code is entered.

#### 3.1.3 Rentals, Services and Promotions (Ankon Sarker)

- **FR-11 (F11):** The system shall book rentals for a date range, charge daily rate × days plus a deposit, and reject overlapping bookings.

- **FR-12 (F12):** The system shall calculate late and damage fees on return and refund the remaining deposit.

- **FR-13 (F13):** The system shall let providers publish weekly time slots and let one student book each slot.

- **FR-14 (F14):** The system shall let users save listings and notify them when a saved item drops in price or is sold.

- **FR-15 (F15):** The system shall validate coupons at checkout against dates, usage limit and minimum order.

#### 3.1.4 Trust, Communication and Platform (Mahmudul Hasan Jami)

- **FR-16 (F16):** The system shall deliver chat messages between buyer and seller in real time, per listing.

- **FR-17 (F17):** The system shall send in-app and email notifications for system events, with read/unread status.

- **FR-18 (F18):** The system shall allow one review per completed transaction and recalculate the seller's trust score.

- **FR-19 (F19):** The system shall let users report listings or users and let admins dismiss, warn, remove or suspend, logging every action.

- **FR-20 (F20):** The system shall credit sellers' wallets with sale price minus commission and process payout requests approved by an admin.
- **FR-21 (F21):** The system shall let students ask public questions on a listing that is on sale, let only the listing's seller answer each one, and let the asker or the seller delete a question.

### 3.2 Non-Functional Requirements

- **NFR-1 Security:** Passwords hashed with bcrypt; CSRF protection and server-side validation on every form; role checks through Laravel Policies.

- **NFR-2 Reliability:** Checkout, rental booking and wallet updates run inside database transactions.

- **NFR-3 Performance:** Search results load within 2 seconds using indexes and pagination.

- **NFR-4 Usability:** Responsive layout with clear field-level error messages.

- **NFR-5 Maintainability:** Business logic kept in models and services, not in views.

### 3.3 External Interface Requirements

- **UI:** Responsive Blade pages with separate student and admin dashboards.

- **Software interfaces:** SSLCommerz payment API (sandbox); SMTP email service.

- **Communication:** HTTPS for all pages; WebSockets (Laravel Reverb) for live messages and notifications.

## 4. Technology Stack and Architectural Overview

### 4.1 Stack Components

| Layer         | Technology                               |
|---------------|------------------------------------------|
| Language      | PHP 8.3                                  |
| Framework     | Laravel 12 (MVC)                         |
| Views         | Blade templates, Tailwind CSS, Alpine.js |
| Database      | PostgreSQL 16 with Eloquent ORM          |
| Real-time     | Laravel Reverb and Echo (WebSockets)     |
| Payments      | SSLCommerz sandbox                       |
| Auth scaffold | Laravel Breeze                           |
| Testing       | PHPUnit / Pest                           |

**Why this stack:** Laravel shows MVC directly in its folder structure, and PostgreSQL enforces key rules in the database itself: an exclusion constraint prevents double-booked rentals (F11) and row locking prevents double-selling at checkout (F7).

### 4.2 High-Level Architecture

<img src="media/image1.png" style="width:6in;height:3.45536in" alt="MVC request flow · 7 components" />

MVC request flow · 7 components

A request enters through a route, the controller coordinates validation and business logic, and only the Blade view produces the HTML the browser receives.

1.  **Model (app/Models):** data, relationships and status rules, for example Listing, Order, Rental, Offer, Wallet.

2.  **View (resources/views):** Blade templates that only display data and collect input.

3.  **Controller (app/Http/Controllers):** receives each request, validates it with Form Requests, checks permissions with Policies, and calls service classes for multi-step business logic.

### 4.3 Main Database Entities

users, categories, listings, listing_images, wanted_requests, cart_items, orders, order_items, payments, offers, meetups, rentals, service_slots, service_bookings, wishlists, coupons, conversations, messages, notifications, reviews, reports, wallets, payout_requests, listing_questions.

## 5. Development Plan (Four One-Week Sprints)

Each sprint starts Saturday with goals posted and ends Friday with an attainment report and pushed code on GitHub.

| Sprint   | Arnab Banik                                                 | G.M. Araf Mahfuz Rakib                     | Ankon Sarker                           | Mahmudul Hasan Jami                         |
|----------|-------------------------------------------------------------|--------------------------------------------|----------------------------------------|---------------------------------------------|
| Sprint 1 | F1 Listing Management                                       | Project setup, migrations, seed data; F6 Shopping Cart | F11 Rental Booking                     | Reverb setup; F16 Real-Time Messaging       |
| Sprint 2 | F2 Search, Filter and Sort                                  | F7 Checkout and Payment; F8 Order Tracking; F21 Listing Questions (added) | F12 Rental Return and Deposit          | F17 Notification Center                     |
| Sprint 3 | F3 Wanted Requests; F4 Listing Expiry                       | F9 Offers and Negotiation                  | F13 Service Slots; F14 Wishlist Alerts | F18 Reviews and Trust Score; F19 Moderation |
| Sprint 4 | F5 Recommendations                                          | F10 Meetup and Handover Code               | F15 Coupon Engine                      | F20 Wallet and Payouts                      |

Sprint 4 also covers integration testing, the README and the demo video.

## 6. Acceptance Criteria

| \#  | A feature is accepted when                                                                                        |
|-----|-------------------------------------------------------------------------------------------------------------------|
| F1  | A listing cannot be published without title, price and an image; a listing with an active order cannot be deleted |
| F2  | Filters combine correctly and only active listings appear; min price above max shows an error                     |
| F3  | A matching new listing notifies the requester; requests close after 30 days                                       |
| F4  | Listings expire after 30 days and leave search; reserved listings never expire                                    |
| F5  | Similar items share the category within ±30% price; the user's own listings never appear                          |
| F6  | Own or sold items cannot be added; the total updates on every change                                              |
| F7  | Two buyers cannot pay for the same item; a failed payment releases it within 15 minutes                           |
| F8  | Invalid status changes are rejected; every change is time-stamped                                                 |
| F9  | Offers at or above the listing price are rejected; offers expire after 48 hours                                   |
| F10 | A wrong code is rejected; 5 wrong attempts lock confirmation                                                      |
| F11 | An overlapping booking for the same item is rejected                                                              |
| F12 | Late fee = daily rate × days late; the remaining deposit is refunded                                              |
| F13 | A booked slot cannot be booked again; no cancelling within 2 hours of the slot                                    |
| F14 | A price drop on a saved item sends a notification showing old and new price                                       |
| F15 | Expired, used-up or below-minimum coupons are rejected with a reason                                              |
| F16 | Messages appear for the other user without page refresh; outsiders cannot read the thread                         |
| F17 | Every listed event creates a notification; users can mark them read                                               |
| F18 | Only one review per completed transaction; the trust score updates immediately                                    |
| F19 | Every admin action is saved in the audit log; suspended users cannot list or buy                                  |
| F20 | A payout above the wallet balance is rejected; approved payouts reduce the balance                                |
| F21 | Only the seller can answer a question; no new questions once a listing is no longer on sale                     |

## 7. Conclusion

CampusTrade gives students one safe place to buy, sell, rent and book services on campus. Its 20 planned features, plus one added during development (F21), are built on Laravel's MVC architecture with PostgreSQL enforcing the critical rules, and the four one-week sprints split the work evenly across the team.

## 

## Feature List and Task Distribution

### 1. Arnab Banik (23201648)

**Assigned Module: Listings & Discovery**

#### Complex Features

1.  **Wanted Requests & Match Alerts**

    - Allow students to post wanted requests specifying the required category, keywords, and maximum price.

    - Automatically match new listings against active wanted requests.

    - Instantly notify requesters when a new listing matches their requirements.

    - Automatically close wanted requests after 30 days.

2.  **Recommendations**

    - Display similar items on each listing based on the same category and a price range within ±30% of the original listing price.

    - Provide a personalized **For You** page based on the user's viewing history.

    - Exclude the user's own listings from all recommendation results.

3.  **Campus Map View**

    - Display available listings on an interactive campus map based on their designated pickup locations, such as halls, departments, gates, and libraries.

    - Allow students to discover items near their preferred locations.

    - Provide category and price filters for map-based listing discovery.

#### Simple Features

4.  **Listing Management**

    - Allow students to create, edit, withdraw, and mark their listings as sold.

    - Support up to five images per listing and include a condition grade.

    - Prevent deletion of listings that have an active order.

    - Automatically expire listings after 30 days.

    - Send an expiry reminder three days before expiration and provide a one-click renewal option.

5.  **Search, Filter & Sort**

    - Allow students to search listings using keywords.

    - Provide filters for category, price range, and item condition.

    - Display only active listings in search results.

### 2. G.M. Araf Mahfuz Rakib (23201417)

**Assigned Module: Buying Flow**

#### Complex Features

6.  **Checkout & Payment**

    - Integrate **SSLCommerz (sandbox mode)** to process payments.

    - Temporarily reserve items during the payment process to ensure that two buyers cannot successfully purchase the same item.

    - Automatically release reserved items within 15 minutes if payment fails.

7.  **Offers & Negotiation**

    - Allow buyers to submit offers below the listed price.

    - Enable sellers to accept, reject, or counter proposed offers.

    - Update offer statuses in real time for both buyers and sellers.

    - Automatically expire offers after 48 hours.

8.  **Meetup & Handover Code**

    - Allow buyers and sellers to agree on a campus meetup time and location.

    - Generate a unique, one-time handover code for each eligible order.

    - Mark an order as handed over only when the seller enters the buyer's correct one-time code.

    - Lock handover confirmation after five incorrect code-entry attempts.

#### Simple Features

9.  **Shopping Cart**

    - Allow students to add available items to their shopping carts.

    - Prevent users from adding their own listings or items that have already been sold.

    - Automatically update the cart total whenever an item is added or removed.

10. **Order History & Tracking**

- Maintain a complete order history for buyers and sellers.

- Track orders through the following stages: Placed → Confirmed → Handed Over → Completed or Cancelled.

- Display the date and time of every order status change.

#### Additional Feature

21. **Listing Questions (public Q&A)**

- Let signed-in students ask public questions under a listing that is on sale.

- Let only the listing's seller answer each question, once, and edit that answer.

- Let the asker or the seller delete a question; old questions stay visible after the listing is sold.

### 3. Ankon Sarker (23201076)

**Assigned Module: Rentals, Services & Promotions**

#### Complex Features

11. **Rental Booking**

- Allow students to rent available items for a selected date range.

- Calculate rental charges using the formula: Daily Rate × Number of Rental Days, plus the required security deposit.

- Prevent overlapping bookings for the same item.

12. **Rental Return & Deposit Settlement**

- Calculate late-return fees based on the daily rental rate multiplied by the number of overdue days.

- Calculate additional damage fees when applicable.

- Deduct applicable fees from the security deposit and refund the remaining balance to the renter.

13. **Service Slot Booking with Video Sessions**

- Allow tutors, repairers, and other service providers to publish recurring weekly availability slots.

- Ensure that each available slot can be booked by only one student.

- Support online service sessions, such as tutoring, through video calls directly within CampusTrade.

- Prevent cancellations within two hours of the scheduled booking time.

#### Simple Features

14. **Wishlist & Price Alerts**

- Allow students to save listings to a personal wishlist.

- Notify users when a saved item's price decreases or when the item is sold.

- Include both the previous and updated prices in price-drop notifications.

15. **Coupon Engine**

- Allow administrators to create discount codes with validity dates, usage limits, and minimum order requirements.

- Validate coupons during checkout.

- Reject invalid or ineligible coupons and clearly explain the reason for rejection.

### 4. Mahmudul Hasan Jami (24301262)

**Assigned Module: Trust, Communication & Payouts**

#### Complex Features

16. **Real-Time Messaging**

- Implement real-time chat between buyers and sellers for individual listings without requiring page refreshes.

- Maintain separate conversation threads for relevant listing interactions.

- Ensure that only authorized participants can access a conversation, preventing outsiders from reading private messages.

17. **Notification Center**

- Provide live in-app notifications and email alerts for system events, including offers, orders, meetups, rentals, price drops, and messages.

- Support read and unread notification states.

- Keep users informed about relevant marketplace activities through a centralized notification center.

18. **Seller Wallet & Payouts**

- Maintain individual seller wallets and credit them with the sale price after deducting the applicable platform commission.

- Allow sellers to submit payout requests from their available wallet balance.

- Require administrator approval before processing payouts.

- Reject payout requests that exceed the seller's available wallet balance.

#### Simple Features

19. **Reviews & Trust Score**

- Allow users to submit one review per completed transaction.

- Automatically update the seller's trust score immediately after a valid review is submitted.

- Use transaction-based reviews to support marketplace transparency and seller accountability.

20. **Report & Moderation**

- Allow users to report suspicious listings or other users.

- Enable administrators to dismiss reports, issue warnings, remove listings, or suspend accounts.

- Maintain an administrative action log recording every moderation decision.

- Prevent suspended users from creating listings or purchasing items.
