<?php

namespace App\Services;

use App\Notifications\ActivityNotification;
use App\Notifications\ListingExpiringSoon;
use App\Notifications\WantedListingPosted;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/**
 * F17: turns a stored notification into what the centre shows. Handles the new ActivityNotification and the two
 * older kinds (F3 wanted matches, F4 expiry reminders), which store their own data.
 */
class NotificationPresenter
{
    /** Kind → icon name (resources/views/components/icon.blade.php). */
    private const ICONS = [
        'message' => 'chat', 'offer' => 'cart', 'order' => 'box', 'meetup' => 'pin',
        'rental' => 'box', 'price_drop' => 'star', 'service' => 'user', 'question' => 'chat', 'wanted' => 'search', 'listing' => 'alert',
        'review' => 'star', 'moderation' => 'alert', 'payout' => 'cart', 'wallet' => 'cart',
    ];

    /** @return array{title: string, body: string, url: ?string, kind: string, icon: string} */
    public function present(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        [$title, $body, $url, $kind] = match ($notification->type) {
            ActivityNotification::class => [
                (string) ($data['title'] ?? 'Notification'), (string) ($data['body'] ?? ''), $data['url'] ?? null, (string) ($data['kind'] ?? 'other'),
            ],
            WantedListingPosted::class => [
                'New match for your wanted request', (string) ($data['title'] ?? ''), $this->listingPath($data), 'wanted',
            ],
            ListingExpiringSoon::class => [
                'A listing is about to expire', ($data['title'] ?? 'Your listing').' comes off the board soon. Renew it to keep it up.', $this->listingPath($data), 'listing',
            ],
            default => ['Notification', '', null, 'other'],
        };

        return [
            'title' => $title,
            'body' => $body,
            'url' => $this->safe($url),
            'kind' => $kind,
            'icon' => self::ICONS[$kind] ?? 'bell',
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function listingPath(array $data): ?string
    {
        return isset($data['listing_id']) ? Str::after(route('listings.show', $data['listing_id']), url('/')) : null;
    }

    /** Only a path on this site: never an outside address, so a stored link cannot send a student elsewhere. */
    private function safe(?string $url): ?string
    {
        return is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : null;
    }
}
