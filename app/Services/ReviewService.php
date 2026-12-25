<?php

namespace App\Services;

use App\Exceptions\TrustRefusal;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Rental;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * F18: the buyer of a completed order, or the renter of a returned rental, reviews the seller or owner, once.
 * The trust score is recalculated in the same transaction, so it is already up to date when the reviewer sees the
 * page. The reviewed student's row is locked first, so two reviews landing together cannot overwrite each other's
 * score. A service booking (F13) can join with one more small method: the table, score and seller page handle any
 * "reviewable".
 */
class ReviewService
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function reviewOrder(Order $order, User $buyer, int $rating, ?string $comment): Review
    {
        return $this->post(
            Order::class, $order->id, $buyer, $rating, $comment,
            sellerIdOf: fn (Order $locked) => $locked->seller_id,
            about: "order {$order->number}",
            noun: 'order',
            notReady: 'You can review a seller once the order is complete.',
        );
    }

    public function reviewRental(Rental $rental, User $renter, int $rating, ?string $comment): Review
    {
        $listing = Listing::query()->select(['id', 'title', 'user_id'])->findOrFail($rental->listing_id);

        return $this->post(
            Rental::class, $rental->id, $renter, $rating, $comment,
            sellerIdOf: fn () => $listing->user_id,
            about: "the rental of {$listing->title}",
            noun: 'rental',
            notReady: 'You can review the owner once the item is returned.',
        );
    }

    /**
     * @param  class-string<Model>  $class  the thing being reviewed
     * @param  callable(Model): int  $sellerIdOf  who is being reviewed, read from the locked row
     */
    private function post(string $class, int $id, User $reviewer, int $rating, ?string $comment, callable $sellerIdOf, string $about, string $noun, string $notReady): Review
    {
        [$review, $seller] = DB::transaction(function () use ($class, $id, $reviewer, $rating, $comment, $sellerIdOf, $noun, $notReady) {
            $locked = $class::query()->lockForUpdate()->findOrFail($id);

            if (! Gate::forUser($reviewer)->allows('review', $locked)) {
                throw TrustRefusal::because($locked->review()->exists() ? "You have already reviewed this {$noun}." : $notReady);
            }

            $seller = User::query()->lockForUpdate()->findOrFail($sellerIdOf($locked));

            $review = new Review(['rating' => $rating, 'comment' => filled($comment) ? trim($comment) : null]);
            $review->reviewer()->associate($reviewer);
            $review->seller()->associate($seller);
            $review->reviewable()->associate($locked);
            $review->save();

            $seller->recalculateTrustScore();

            return [$review, $seller];
        });

        // After the commit: tell the reviewed student. A failure here never undoes the review.
        $this->notifications->notify(
            $seller, 'review', 'New review',
            "{$reviewer->name} rated you {$rating} out of 5 for {$about}.",
            route('sellers.show', $seller),
        );

        return $review;
    }
}
