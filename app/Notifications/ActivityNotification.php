<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * F17: one alert for the notification centre and, when asked ($email), the student's email. Every kind of event
 * (offer, order, meetup, message, rental, price_drop, ...) uses this one class, so the centre shows them all alike.
 * Send it through App\Services\NotificationService, never with ->notify() directly: that service keeps a mail
 * failure from breaking the action and can fold repeats (e.g. several chat messages) into one alert.
 *
 * Email is only for things a student must act on and may miss (see NotificationService). The centre entry is saved
 * at once ('sync'), so badges are right; the email goes on the queue (php artisan queue:work), so the click that
 * caused it never waits for the mail server. A chat email waits a few minutes and is dropped if the alert was read.
 *
 * $toast: show a short live message when it arrives. Callers that already send their own live message
 * (offers, orders, meetups, chat) pass false, so the student is not told twice.
 */
class ActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $url = null,
        public readonly bool $toast = true,
        public readonly bool $email = false,
        public readonly ?string $key = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->email ? ['database', 'mail'] : ['database'];
    }

    /** The centre entry now, the email in the background. @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync', 'mail' => config('queue.default')];
    }

    /** A chat email waits, so a student already in the app is not emailed about what they just read. */
    public function withDelay(object $notifiable): array
    {
        return $this->kind === 'message' ? ['mail' => now()->addMinutes((int) config('campustrade.message_email_delay_minutes'))] : [];
    }

    /** Checked when the queued email is about to go: a chat alert that was read meanwhile sends nothing. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        if ($channel !== 'mail' || $this->kind !== 'message') {
            return true;
        }

        return $notifiable->unreadNotifications()->whereKey($this->id)->exists();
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
