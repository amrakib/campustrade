<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Notifications\ListingExpiringSoon;
use App\Notifications\WantedListingPosted;
use App\Services\LiveUpdates;
use Illuminate\Notifications\Events\NotificationSent;

/** F3/F4 live: a stored notification arrived, so its navbar count goes up now and a short message shows. */
class PushNotificationUpdate
{
    public function __construct(private readonly LiveUpdates $live) {}

    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database' || ! $event->notifiable instanceof User) {
            return;
        }

        $n = $event->notification;

        // F17: callers that send their own live message pass toast: false and send the counts themselves.
        if ($n instanceof ActivityNotification && ! $n->toast) {
            return;
        }

        [$topic, $message, $url] = match (true) {
            $n instanceof WantedListingPosted => ['wanted', "New match for your wanted request: {$n->listing->title}", route('listings.show', $n->listing)],
            $n instanceof ListingExpiringSoon => ['my-listings', "{$n->listing->title} comes off the board soon. Renew it to keep it up.", route('listings.show', $n->listing)],
            $n instanceof ActivityNotification => ['notifications', "{$n->title}. {$n->body}", $n->url === null ? null : url($n->url)],
            default => ['notifications', null, null],
        };

        $this->live->user($event->notifiable, [$topic], $message, $url);
    }
}
