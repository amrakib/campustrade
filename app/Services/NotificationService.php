<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Str;
use Throwable;

/**
 * F17: the one way to alert a student. It stores the alert for the notification centre and, when $email is true,
 * emails it (in the background, through the queue). Email only what a student must act on and may miss: a new paid
 * order, a cancellation, a chat message left unread. Everything else is seen in the app, so leave $email false.
 * Call it AFTER the transaction commits, never inside it. A mail or database error is logged, never thrown:
 * the action that caused the alert has already happened.
 *
 *   $notifications->notify($user, 'rental', 'Rental confirmed', 'Your booking for ... is confirmed.', route('...'));
 *
 * $kind: offer, order, meetup, message, rental, price_drop (any other word shows with a plain bell).
 * $toast: also show a live message (resources/js/live.js). Leave true unless the caller sends its own live message.
 * $key: folds repeats, so while one alert with this key is unread, no second one is stored (used for chat threads).
 */
class NotificationService
{
    public function notify(
        User $to,
        string $kind,
        string $title,
        string $body,
        ?string $url = null,
        bool $toast = true,
        bool $email = false,
        ?string $key = null,
    ): void {
        try {
            if ($key !== null && $this->hasUnread($to, $key)) {
                return;
            }

            $to->notify(new ActivityNotification($kind, $title, $body, $this->path($url), $toast, $email, $key));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function hasUnread(User $user, string $key): bool
    {
        return $user->unreadNotifications()
            ->where('type', ActivityNotification::class)
            ->where('data->key', $key)
            ->exists();
    }

    /** Stored as a path ("/orders/CT-1"), so the link works from a phone, the scheduler and any APP_URL. */
    private function path(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $path = Str::after($url, url('/'));

        return str_starts_with($path, '/') ? $path : '/'.ltrim($path, '/');
    }
}
