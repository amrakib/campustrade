<?php

namespace App\Models;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One SSLCommerz transaction: a checkout (one order per seller), a rental or a service booking. */
class Payment extends Model
{
    use HasFactory;

    /** Mirror the database defaults so new models are consistent before refresh. */
    protected $attributes = ['status' => 'initiated', 'discount_amount' => 0];

    protected $fillable = ['purpose', 'tran_id', 'subtotal', 'coupon_id', 'discount_amount', 'amount', 'expires_at'];

    protected function casts(): array
    {
        return [
            'purpose' => PaymentPurpose::class,
            'status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function rental(): HasOne
    {
        return $this->hasOne(Rental::class);
    }

    public function serviceBooking(): HasOne
    {
        return $this->hasOne(ServiceBooking::class);
    }

    public function isExpired(): bool
    {
        return $this->status === PaymentStatus::Initiated && $this->expires_at->isPast();
    }
}
