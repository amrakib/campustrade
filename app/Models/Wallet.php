<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F20. The balance only changes through WalletService (Sprint 4), which locks
 * the row FOR UPDATE inside a transaction and writes a wallet_transactions row.
 * CHECK (balance >= 0) is the database backstop.
 */
class Wallet extends Model
{
    use HasFactory;

    protected $attributes = ['balance' => 0];

    protected $fillable = ['user_id'];

    protected function casts(): array
    {
        return ['balance' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest('id');
    }

    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class);
    }
}
