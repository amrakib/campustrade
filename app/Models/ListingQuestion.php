<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** F21: a public question on a listing. Only the seller answers, once, on the same row. */
class ListingQuestion extends Model
{
    use HasFactory;

    protected $fillable = ['body', 'answer'];

    protected function casts(): array
    {
        return ['answered_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asker_id');
    }

    public function isAnswered(): bool
    {
        return $this->answered_at !== null;
    }
}
