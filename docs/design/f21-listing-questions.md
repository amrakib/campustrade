# F21 Listing Questions (public Q&A): design

Owner: Araf. An additional feature, not in the original SRS; it is added there as F21.

## Why

Buyers often have the same questions about an item ("Is the charger included?"). Today the only way to ask
will be F16's private chat, so the seller answers the same question again in every chat and other buyers never
see the answer. A public Q&A under each listing lets the seller answer once, for everyone.

## Goals

- Signed-in students can ask a question under a listing; everyone who can see the listing can read the questions and answers.
- Only the listing's seller answers, once per question, and can edit that answer.
- The asker can delete their own question; the seller can delete any question on their own listing.

## Non-goals

- Threads, replies from other buyers, likes or votes. (Experiences with the seller belong in F18 reviews.)
- Private talk such as price or meetup details (F16 chat).
- Reporting a question and admin removal (F19, Jami's). `ListingQuestion` is registered in the morph map as `listing_question`, so `reports.reportable` can point at a question and F19 can cover them without a schema change.
- Notifying the seller of a new question (F17, Jami's). It can be added later by listening for a new question.

## Anti-goals

- A public thread that turns into a chat, an argument or a list of phone numbers.
- Changing Arnab's listing controller or adding more than a one-line hook to his listing page.

## Approaches considered

1. **One table, the answer on the question's row (chosen).** `listing_questions` holds the question and its answer.
   "At most one answer" is enforced by the shape of the table; listing them is one query.
2. A general `comments` table where answers point at their question. Ready for threads, but threads are a non-goal,
   and "one answer, only from the seller" would have to be enforced in code.
3. Reusing F16's `conversations`/`messages`. Ruled out: Jami's tables, and built to be private.

## Data

New table `listing_questions` (new migration):

| Column | Type | Notes |
|---|---|---|
| id | bigint | |
| listing_id | FK listings | cascade on delete |
| asker_id | FK users | cascade on delete (a deleted account takes its questions with it) |
| body | text | the question, 3–500 characters |
| answer | text, nullable | the seller's answer, 1–1000 characters |
| answered_at | timestamptz, nullable | set when first answered, updated when the answer is edited |
| created_at, updated_at | timestamptz | |

- CHECK: `answer` and `answered_at` are both null or both set.
- Index: `(listing_id, created_at)`.
- Model `ListingQuestion`, with `Listing::questions()` (has many) and `User::questions()`. Both relations are added in a single line each; the listing model is shared with Arnab.

## Rules (policy `ListingQuestionPolicy`)

| Action | Who | When |
|---|---|---|
| Read | anyone who can view the listing (existing `ListingPolicy::view`) | always |
| Ask | signed-in student who is not the seller, not an admin, not suspended | listing is `active` |
| Answer / edit answer | the listing's seller, not suspended | while the listing can be viewed |
| Delete | the asker, or the listing's seller | always |

My calls:

- **Questions close with the listing:** asking is allowed only on `active` listings. Old questions stay visible on reserved and sold listings.
- **No editing a question.** It would change what the seller answered, so the asker deletes and asks again instead.
- **No separate "delete answer".** The seller can edit it.
- **Asking is rate-limited** to 10 a minute per user (Laravel `throttle`).
- **Every action is re-checked on the server** through the policy. Hidden buttons alone are not enough.

## Pages and flow

- `<x-listing-questions :listing="$listing" />` is a component. Its class (`app/View/Components/ListingQuestions.php`) loads the listing's questions with their askers. Arnab's `listings/show.blade.php` gets this single line below the main section.
- **The section shows, top to bottom:**
  - the heading "Questions about this item (n)";
  - the ask form for those allowed to ask, "Log in to ask the seller" for guests, or a short note when asking is closed;
  - the questions, newest first.
- **Each question shows** the asker's first name and how long ago it was asked, then the answer, labelled "Seller", or "Not answered yet".
- **The seller sees** an answer field under each unanswered question, and "Edit answer" on answered ones.
- **Forms are plain posts** that redirect back to `#questions` with a status message. Validation errors show under the field.
- **Routes** (inside the `auth` group):
  - `POST /listings/{listing}/questions` → `ListingQuestionController@store` (`AskQuestionRequest`, `throttle:10,1`);
  - `PUT /questions/{question}/answer` → `@answer` (`AnswerQuestionRequest`);
  - `DELETE /questions/{question}` → `@destroy`.
- **States:**
  - empty: "No questions yet. Ask the seller anything about this item.";
  - closed listing: "This listing is closed to new questions.";
  - the layout works at phone width.
- **Style:** follows `docs/DESIGN.md`: a `.plate`, the house buttons, and the `link-paint` style for small actions.
- **Names:** first names only, as on listing cards.

My call: no paging. Every question is shown, newest first. `shortcut: no pagination; add it if a listing ever gets more than about 50 questions.`

## Tests (`tests/Feature/Questions/`)

- **Asking:** a student can ask on an active listing. The seller, a guest, an admin and a suspended user cannot. Nobody can ask on a sold or withdrawn listing. The length limits are checked.
- **Answering:** only the seller can answer or edit, and answering sets `answered_at`.
- **Deleting:** the asker and the seller can delete; anyone else gets 403.
- **The page:** it shows questions, answers and the right form for each kind of viewer. Questions on a withdrawn listing aren't public, because the page 404s for others.
- **The table:** the CHECK constraint rejects an answer without `answered_at`.

## Other changes

- **SRS:**
  - an F21 row and FR-21, marked "additional feature (Araf)";
  - an acceptance line: only the seller can answer, and no questions are possible on closed listings;
  - Section 5 ownership.
- **Diagrams:** `docs/ERD.md` and `docs/class-diagram.md` gain the new table, class and relations.
- **Seed data:** a few questions, some answered, on the demo listings.
- **Log:** an entry in `docs/amrakib.md`.

## Left to the builder

The exact wording, spacing and Tailwind classes, within `docs/DESIGN.md`.
