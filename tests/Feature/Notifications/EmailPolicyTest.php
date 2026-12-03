<?php

use App\Enums\OrderStatus;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\ChatService;
use App\Services\OfferService;
use App\Services\OrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/*
 * F17 email policy: email only when someone must act and may not be in the app. A new paid order (the seller),
 * a cancellation (both), and a chat message still unread after a while. Everything else stays in the app.
 */

beforeEach(function () {
    $this->buyer = User::factory()->create();
    $this->seller = User::factory()->create();
});

/** The channels the latest alert to $user was sent on. */
function alertChannels(User $user, string $kind): ?array
{
    $found = null;
    Notification::assertSentTo($user, ActivityNotification::class, function (ActivityNotification $n, array $channels) use ($kind, &$found) {
        if ($n->kind === $kind) {
            $found = $channels;
        }

        return true;
    });

    return $found;
}

it('keeps offer alerts in the app, without email', function () {
    Notification::fake();
    $listing = Listing::factory()->create(['user_id' => $this->seller->id, 'price' => 1200]);

    app(OfferService::class)->make($this->buyer, $listing, 90000);

    expect(alertChannels($this->seller, 'offer'))->toBe(['database']);
});

it('emails the seller about a new paid order, but not the buyer about its confirmation', function () {
    Notification::fake();
    $order = orderBetween($this->buyer, $this->seller, 'pending_payment');

    DB::transaction(fn () => $order->transitionTo(OrderStatus::Placed));
    expect(alertChannels($this->seller, 'order'))->toBe(['database', 'mail']);

    app(OrderService::class)->confirm($order->fresh(), $this->seller);
    expect(alertChannels($this->buyer, 'order'))->toBe(['database']);
});

it('emails both students when an order is cancelled', function () {
    Notification::fake();
    $order = orderBetween($this->buyer, $this->seller);

    app(OrderService::class)->cancel($order, $this->seller, null);

    expect(alertChannels($this->buyer, 'order'))->toBe(['database', 'mail'])
        ->and(alertChannels($this->seller, 'order'))->toBe(['database', 'mail']);
});

it('emails about a chat message only after a delay, and not if it was read by then', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id]);
    $chat = app(ChatService::class);
    $conversation = $chat->start($this->buyer, $listing);
    config(['queue.default' => 'database']); // the real queue the app uses, so the email job is stored, not sent

    $chat->send($conversation, $this->buyer, 'Still available?');

    // The centre entry is saved at once; the email waits in the jobs table until the delay is over.
    expect($this->seller->unreadNotifications()->count())->toBe(1);
    $job = DB::table('jobs')->sole();
    expect(json_decode($job->payload, true)['displayName'])->toBe(ActivityNotification::class)
        ->and(abs($job->available_at - now()->addMinutes(config('campustrade.message_email_delay_minutes'))->getTimestamp()))->toBeLessThan(5);

    // The seller opens the thread before the delay ends: the queued email is dropped.
    $alert = $this->seller->unreadNotifications()->first();
    $chat->markRead($conversation, $this->seller);
    $pending = new ActivityNotification('message', 't', 'b', email: true);
    $pending->id = $alert->id;
    expect($pending->shouldSend($this->seller, 'mail'))->toBeFalse();
});

it('sends a queued email when the worker runs', function () {
    config(['queue.default' => 'database']);
    $order = orderBetween($this->buyer, $this->seller);

    app(OrderService::class)->cancel($order, $this->seller, null);
    expect(DB::table('jobs')->count())->toBe(2); // one email each, waiting; the click didn't send them

    Artisan::call('queue:work', ['--stop-when-empty' => true]);

    $sent = app('mailer')->getSymfonyTransport()->messages();
    expect(DB::table('jobs')->count())->toBe(0)
        ->and($sent)->toHaveCount(2)
        ->and($sent[0]->getOriginalMessage()->getSubject())->toStartWith('Order CT-');
});
