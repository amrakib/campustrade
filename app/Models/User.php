<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Must verify the university email before trading: only a real student can read that inbox. */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * role, trust_score and suspension fields are deliberately not mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'trust_score' => 'decimal:2',
            'suspended_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Only students in good standing trade: list, buy, rent, book, offer, chat and withdraw. */
    public function canTrade(): bool
    {
        return ! $this->isAdmin() && ! $this->isSuspended();
    }

    /** Why this account can't do that ("buy", "rent", …), ready to show; null when it can. */
    public function tradeBan(string $doing): ?string
    {
        return match (true) {
            $this->isAdmin() => "Admin accounts can't {$doing}. Use a student account.",
            $this->isSuspended() => "Your account is suspended, so you can't {$doing} right now.",
            default => null,
        };
    }

    /** The campus code for a university email ("rafi@g.bracu.ac.bd" → "bracu"), or null if not a university. */
    public static function campusForEmail(string $email): ?string
    {
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        foreach (config('campustrade.campus_domains') as $allowed => $campus) {
            $base = ltrim($allowed, '*.');
            if ($domain === $base || (str_starts_with($allowed, '*.') && str_ends_with($domain, '.'.$base))) {
                return $campus;
            }
        }

        return null;
    }

    /** Sign-up is for students only: the email must end in an allowed university domain. */
    public static function hasUniversityEmail(string $email): bool
    {
        return self::campusForEmail($email) !== null;
    }

    /** The campus always follows the email: set on sign-up and whenever the email (or campus) changes. */
    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty(['email', 'campus']) || $user->campus === null) {
                $user->campus = self::campusForEmail((string) $user->email);
            }
        });
    }

    /** Validation rule for sign-up and profile edits. */
    public static function universityEmailRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || ! self::hasUniversityEmail($value)) {
                $fail('Use your university email address to join CampusTrade.');
            }
        };
    }

    /** F19: suspended users cannot list or buy. */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * F18: Bayesian average (C·m + Σ ratings) / (C + n), so a seller with one
     * 5-star review doesn't outrank one with fifty 4.8s. Null when unreviewed.
     */
    public function recalculateTrustScore(): void
    {
        $stats = $this->reviewsReceived()->toBase()
            ->selectRaw('count(*) as n, coalesce(sum(rating), 0) as total')
            ->first();

        $prior = (float) config('campustrade.trust_score_prior_mean');
        $weight = (int) config('campustrade.trust_score_prior_weight');

        $this->forceFill([
            'reviews_count' => (int) $stats->n,
            'trust_score' => $stats->n > 0
                ? round(($weight * $prior + $stats->total) / ($weight + $stats->n), 2)
                : null,
        ])->save();
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class, 'buyer_id');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class, 'renter_id');
    }

    public function serviceBookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class, 'student_id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function wantedRequests(): HasMany
    {
        return $this->hasMany(WantedRequest::class);
    }

    public function listingViews(): HasMany
    {
        return $this->hasMany(ListingView::class);
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'seller_id');
    }

    public function reviewsWritten(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    /** F21: questions this user asked on listings. */
    public function questions(): HasMany
    {
        return $this->hasMany(ListingQuestion::class, 'asker_id');
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }
}
