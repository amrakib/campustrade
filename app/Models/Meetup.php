<?php

namespace App\Models;

use App\Enums\MeetupStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Meetup extends Model
{
    use HasFactory;

    /** Mirror the database defaults so new models are consistent before refresh. */
    protected $attributes = ['status' => 'proposed'];

    protected $fillable = ['location', 'scheduled_at'];

    protected function casts(): array
    {
        return [
            'status' => MeetupStatus::class,
            'scheduled_at' => 'datetime',
            'agreed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}
