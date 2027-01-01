<?php

namespace App\Models;

use App\Enums\ListingCondition;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Listing extends Model
{
    use HasFactory;

    /** Mirror the database defaults so new models are consistent before refresh. */
    protected $attributes = ['status' => 'active', 'views_count' => 0];

    protected $fillable = [
        'category_id', 'type', 'title', 'description', 'condition',
        'price', 'daily_rate', 'deposit_amount', 'pickup_location',
    ];

    /** search_vector is a generated tsvector column; keep it out of arrays and JSON. */
    protected $hidden = ['search_vector'];

    protected function casts(): array
    {
        return [
            'type' => ListingType::class,
            'condition' => ListingCondition::class,
            'status' => ListingStatus::class,
            'price' => 'decimal:2',
            'daily_rate' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'reserved_until' => 'datetime',
            'expires_at' => 'datetime',
            'expiry_reminded_at' => 'datetime',
        ];
    }

    // ---- Relationships ----------------------------------------------------

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('position');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function serviceSlots(): HasMany
    {
        return $this->hasMany(ServiceSlot::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /** F21: public questions. Each loaded question gets this listing as its `listing` (no extra query). */
    public function questions(): HasMany
    {
        return $this->hasMany(ListingQuestion::class)->chaperone();
    }

    // ---- Scopes -----------------------------------------------------------

    /** F2 / F4: only active listings appear in search and browse. */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', ListingStatus::Active);
    }

    public function scopeOfType(Builder $query, ListingType $type): void
    {
        $query->where('type', $type);
    }

    /** F2: PostgreSQL full-text search over the generated, GIN-indexed search_vector. */
    public function scopeSearch(Builder $query, ?string $terms): void
    {
        if (blank($terms)) {
            return;
        }

        $query->whereRaw("search_vector @@ websearch_to_tsquery('english', ?)", [$terms]);
    }

    /** F2: listings from sellers on this campus. A listing's campus is its seller's campus. */
    public function scopeFromCampus(Builder $query, ?string $campus): void
    {
        if ($campus !== null) {
            $query->whereHas('seller', fn (Builder $q) => $q->where('campus', $campus));
        }
    }

    /** F2: the amount buyers see (price, or a rental's daily rate) within a range; null bounds are open. */
    public function scopePriceBetween(Builder $query, ?string $min, ?string $max): void
    {
        $query->when($min !== null, fn (Builder $q) => $q->whereRaw('coalesce(price, daily_rate) >= ?', [$min]))
            ->when($max !== null, fn (Builder $q) => $q->whereRaw('coalesce(price, daily_rate) <= ?', [$max]));
    }

    /** F2: the price slider's top end: the highest price on sale (a rental's daily rate), rounded up to 500. */
    public static function priceCeiling(): int
    {
        $highest = (float) static::active()->selectRaw('max(coalesce(price, daily_rate)) as highest')->value('highest');

        return max(1000, (int) ceil($highest / 500) * 500);
    }

    /** F2: board order. Ties fall back to newest first so paging is stable. */
    public function scopeSorted(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderByRaw('coalesce(price, daily_rate) asc'),
            'price_desc' => $query->orderByRaw('coalesce(price, daily_rate) desc'),
            default => null,
        };
        $query->latest()->orderByDesc('id');
    }

    // ---- Rules ------------------------------------------------------------

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /** F4: still on the board but inside the reminder window, so the seller may renew early. */
    public function expiresSoon(): bool
    {
        return $this->status === ListingStatus::Active && $this->expires_at !== null
            && $this->expires_at->lte(now()->addDays((int) config('campustrade.listing_expiry_reminder_days')));
    }

    public function isAvailable(): bool
    {
        return $this->status === ListingStatus::Active;
    }

    /** F1: a listing with an active order cannot be deleted. */
    public function hasActiveOrder(): bool
    {
        $activeStatuses = array_values(array_filter(
            OrderStatus::cases(),
            fn (OrderStatus $status) => $status->isActive(),
        ));

        return $this->orderItems()
            ->whereHas('order', fn (Builder $q) => $q->whereIn('status', $activeStatuses))
            ->exists();
    }

    /**
     * Put held or sold listings back on the board after a payment or order fell through. A suspended seller's
     * go to "withdrawn" instead (F19). Call inside the transaction, after lockForCheckout().
     *
     * @param  list<int>  $ids
     */
    public static function putBackOnSale(array $ids, ListingStatus $from): void
    {
        static::query()->whereIn('id', $ids)->where('status', $from)->update([
            'status' => DB::raw("CASE WHEN EXISTS (SELECT 1 FROM users WHERE users.id = listings.user_id AND users.suspended_at IS NOT NULL) THEN 'withdrawn' ELSE 'active' END"),
            'reserved_until' => null,
        ]);
    }

    /**
     * F7: lock the given listings with SELECT ... FOR UPDATE, in id order so two
     * concurrent checkouts cannot deadlock. Must run inside DB::transaction().
     * A second buyer blocks here until the first transaction commits, then
     * re-reads the row and sees it as reserved.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Listing>
     */
    public static function lockForCheckout(array $ids): Collection
    {
        return static::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }
}
