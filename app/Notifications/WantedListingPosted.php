<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Models\WantedRequest;
use Illuminate\Notifications\Notification;

/**
 * F3: a listing matching one of your wanted requests was just posted.
 * Stored in Laravel's notifications table, so the F17 notification centre can show it too.
 */
class WantedListingPosted extends Notification
{
    public function __construct(public WantedRequest $wanted, public Listing $listing) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'wanted_request_id' => $this->wanted->id,
            'keywords' => $this->wanted->keywords,
            'listing_id' => $this->listing->id,
            'title' => $this->listing->title,
        ];
    }
}
