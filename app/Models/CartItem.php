<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = ['listing_id'];

    /** Set by CartService::summary: the buyer's own open checkout is holding this listing, so they may pay again. */
    public bool $heldByBuyer = false;

    /** F9: set by CartService::summary(): the poisha this buyer pays, and whether their accepted offer set it. */
    public ?int $pricePoisha = null;

    public bool $offerPrice = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** F6: can this item still be bought? (A listing can sell while it sits in a cart.) */
    public function isAvailable(): bool
    {
        return $this->listing->type === ListingType::Sale
            && ($this->listing->status === ListingStatus::Active
                || ($this->heldByBuyer && $this->listing->status === ListingStatus::Reserved));
    }
}
