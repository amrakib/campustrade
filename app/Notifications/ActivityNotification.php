<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * F17: one alert for the notification centre and, by default, the student's email. Every kind of event
 * (offer, order, meetup, message, rental, price_drop, ...) uses this one class, so the centre shows them all alike.
 * Send it through App\Services\NotificationService, never with ->notify() directly: that service keeps a mail
 * failure from breaking the action and can fold repeats (e.g. several chat messages) into one alert.
 *
 * $toast: show a short live message when it arrives. Callers that already send their own live message
 * (offers, orders, meetups, chat) pass false, so the student is not told twice.
 */
class ActivityNotification extends Notification
{
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $url = null,
        public readonly bool $toast = true,
        public readonly bool $email = true,
        public readonly ?string $key = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->email ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'key' => $this->key,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title.' · '.config('app.name', 'CampusTrade'))
            ->greeting('Hi '.Str::of($notifiable->name)->before(' ').',')
            ->line($this->body);

        if ($this->url !== null) {
            $mail->action('Open in '.config('app.name', 'CampusTrade'), url($this->url));
        }

        return $mail->line('You get this because you have a CampusTrade account.');
    }
}
