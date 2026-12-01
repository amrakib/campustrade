<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Notifications\Notification;

/**
 * F4: your listing comes off the board in 3 days unless you renew it.
 * Stored in Laravel's notifications table, so the F17 notification centre can show it too.
 */
class ListingExpiringSoon extends Notification
{
    public function __construct(public Listing $listing) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'listing_id' => $this->listing->id,
            'title' => $this->listing->title,
            'expires_at' => $this->listing->expires_at->toIso8601String(),
        ];
    }
}
