<?php

use App\Events\LiveUpdate;
use App\Models\Listing;
use App\Models\User;
use App\Models\WantedRequest;
use App\Notifications\ActivityNotification;
use App\Notifications\ListingExpiringSoon;
use App\Notifications\WantedListingPosted;
use App\Services\MeetupService;
use App\Services\NavCounts;
use App\Services\NotificationService;
use App\Services\OfferService;
use App\Services\OrderService;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

/* F17 Notification centre: alerts for offers, orders, meetups, messages and more; stored, emailed, listed, marked read. */

beforeEach(function () {
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
});

/** A stored alert for $user, without email, the way another feature would leave one. */
function alertFor(User $user, string $title, string $body = 'Something happened.', ?string $url = '/orders'): void
{
    $user->notify(new ActivityNotification('order', $title, $body, $url, toast: false, email: false));
}

function alertNudges(User $user): array
{
    $channel = 'private-App.Models.User.'.$user->id;

    return Event::dispatched(LiveUpdate::class, fn (LiveUpdate $e) => collect($e->broadcastOn())->contains(fn ($c) => $c->name === $channel))
        ->map(fn (array $args) => $args[0]->broadcastWith())->values()->all();
}

// ---- The service -------------------------------------------------------------------------------------------

it('stores an alert, without an email unless asked (most alerts are seen in the app)', function () {
    Notification::fake();

    app(NotificationService::class)->notify($this->buyer, 'rental', 'Rental confirmed', 'Your booking is confirmed.', route('orders.index'));

    Notification::assertSentTo($this->buyer, ActivityNotification::class, fn (ActivityNotification $n, array $channels) => $channels === ['database']
        && $n->kind === 'rental' && $n->title === 'Rental confirmed' && $n->url === '/orders');
});

it('emails an alert when asked', function () {
    Notification::fake();

    app(NotificationService::class)->notify($this->buyer, 'rental', 'Rental confirmed', 'Your booking is confirmed.', null, email: true);

    Notification::assertSentTo($this->buyer, ActivityNotification::class, fn ($n, array $channels) => $channels === ['database', 'mail']);
});

it('can skip the email', function () {
    Notification::fake();

    app(NotificationService::class)->notify($this->buyer, 'price_drop', 'Price dropped', 'Now Tk 400.', null, email: false);

    Notification::assertSentTo($this->buyer, ActivityNotification::class, fn ($n, array $channels) => $channels === ['database']);
});

it('keeps the alert for the centre and counts it as unread', function () {
    $listing = Listing::factory()->create();

    app(NotificationService::class)->notify($this->buyer, 'price_drop', 'Price dropped', 'Desk lamp is now Tk 400.', route('listings.show', $listing));

    $alert = $this->buyer->notifications()->first();
    expect($alert->data)->toMatchArray(['kind' => 'price_drop', 'title' => 'Price dropped', 'body' => 'Desk lamp is now Tk 400.', 'url' => '/listings/'.$listing->id])
        ->and($alert->read_at)->toBeNull()
        ->and(app(NavCounts::class)->for($this->buyer)['notifications'])->toBe(1);
});

it('folds repeats that share a key while the first is unread', function () {
    $service = app(NotificationService::class);

    $service->notify($this->buyer, 'message', 'New message', 'One', null, key: 'conversation:1');
    $service->notify($this->buyer, 'message', 'New message', 'Two', null, key: 'conversation:1');
    $service->notify($this->buyer, 'message', 'New message', 'Other thread', null, key: 'conversation:2');
    expect($this->buyer->notifications()->count())->toBe(2);

    $this->buyer->unreadNotifications()->update(['read_at' => now()]);
    $service->notify($this->buyer, 'message', 'New message', 'Three', null, key: 'conversation:1');
    expect($this->buyer->notifications()->count())->toBe(3);
});

it('never breaks the action when sending fails', function () {
    $this->mock(Dispatcher::class, fn ($mock) => $mock->shouldReceive('send')->andThrow(new RuntimeException('mail is down')));

    app(NotificationService::class)->notify($this->buyer, 'offer', 'Offer update', 'Something.', null);

    expect($this->buyer->notifications()->count())->toBe(0);
});

it('shows a live message when asked to, and only updates the counts when not', function () {
    Event::fake([LiveUpdate::class]);
    $service = app(NotificationService::class);

    $service->notify($this->buyer, 'price_drop', 'Price dropped', 'Desk lamp is now Tk 400.', null, email: false); // toast by default
    $nudges = alertNudges($this->buyer);
    expect($nudges)->toHaveCount(1)
        ->and($nudges[0]['message'])->toBe('Price dropped. Desk lamp is now Tk 400.')
        ->and($nudges[0]['topics'])->toBe(['notifications'])
        ->and($nudges[0]['counts']['notifications'])->toBe(1);

    $service->notify($this->seller, 'offer', 'Offer update', 'Quiet.', null, toast: false, email: false); // the caller sends its own message
    expect(alertNudges($this->seller))->toBe([]);
});

// ---- The events that leave an alert ------------------------------------------------------------------------

it('alerts the seller about a new offer', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id, 'price' => 1200, 'title' => 'Calculus book']);

    app(OfferService::class)->make($this->buyer, $listing, 90000);

    $alert = $this->seller->notifications()->first();
    expect($alert->data['kind'])->toBe('offer')
        ->and($alert->data['body'])->toBe('Rafi Buyer offered Tk 900 for Calculus book.')
        ->and($alert->data['url'])->toBe('/offers?tab=selling')
        ->and($this->buyer->notifications()->count())->toBe(0);
});

it('alerts the buyer when the seller confirms an order', function () {
    $order = orderBetween($this->buyer, $this->seller);

    app(OrderService::class)->confirm($order, $this->seller);

    $alert = $this->buyer->notifications()->first();
    expect($alert->data['kind'])->toBe('order')
        ->and($alert->data['title'])->toBe("Order {$order->number}")
        ->and($alert->data['body'])->toBe("Mehjabin Seller confirmed {$order->number}. Your handover code is ready.")
        ->and($alert->data['url'])->toBe('/orders/'.$order->number)
        ->and($this->seller->notifications()->count())->toBe(0); // the seller did it themselves
});

it('alerts the other student about a meetup suggestion', function () {
    $order = orderBetween($this->buyer, $this->seller, 'confirmed');

    app(MeetupService::class)->propose($order, $this->buyer, 'Library steps', now()->addDays(2));

    $alert = $this->seller->notifications()->first();
    expect($alert->data['kind'])->toBe('meetup')->and($alert->data['body'])->toContain('Rafi Buyer suggested meeting at Library steps');
    expect($this->buyer->notifications()->count())->toBe(0);
});

// ---- The centre --------------------------------------------------------------------------------------------

it('lists my alerts, newest first, and nobody else\'s', function () {
    alertFor($this->buyer, 'Older alert');
    alertFor($this->buyer, 'Newer alert');
    alertFor($this->seller, 'Seller only alert');

    $this->actingAs($this->buyer)->get(route('notifications.index'))
        ->assertOk()->assertSee('Mark all as read (2)')->assertSee('Newer alert')->assertDontSee('Seller only alert');
});

it('filters to the unread ones', function () {
    alertFor($this->buyer, 'Old news');
    alertFor($this->buyer, 'Fresh news');
    $this->buyer->notifications()->get()->firstWhere('data.title', 'Old news')->markAsRead();

    $this->actingAs($this->buyer)->get(route('notifications.index', ['filter' => 'unread']))
        ->assertOk()->assertSee('Fresh news')->assertDontSee('Old news');
});

it('says so when there is nothing', function () {
    $this->actingAs($this->buyer)->get(route('notifications.index'))->assertOk()->assertSee('No notifications yet.');
});

it('marks one alert read and goes to what it is about', function () {
    alertFor($this->buyer, 'Offer update', 'Something.', '/offers');
    $alert = $this->buyer->notifications()->first();

    $this->actingAs($this->buyer)->post(route('notifications.read', $alert->id))->assertRedirect('/offers');

    expect($alert->fresh()->read_at)->not->toBeNull();
});

it('will not let me read someone else\'s alert', function () {
    alertFor($this->buyer, 'Private alert');
    $alert = $this->buyer->notifications()->first();

    $this->actingAs($this->seller)->post(route('notifications.read', $alert->id))->assertNotFound();

    expect($alert->fresh()->read_at)->toBeNull();
});

it('marks everything read at once', function () {
    alertFor($this->buyer, 'One');
    alertFor($this->buyer, 'Two');
    alertFor($this->seller, 'Not mine');

    $this->actingAs($this->buyer)->post(route('notifications.read-all'))->assertRedirect(route('notifications.index'));

    expect($this->buyer->unreadNotifications()->count())->toBe(0)->and($this->seller->unreadNotifications()->count())->toBe(1);
});

it('never sends a student to an outside address', function () {
    $this->buyer->notify(new ActivityNotification('offer', 'Odd link', 'Body', '//evil.example/phish', toast: false, email: false));
    $alert = $this->buyer->notifications()->first();

    $this->actingAs($this->buyer)->post(route('notifications.read', $alert->id))->assertRedirect(route('notifications.index'));
});

it('also shows the older wanted-match and expiry alerts', function () {
    $listing = Listing::factory()->create(['title' => 'Desk lamp', 'expires_at' => now()->addDays(2)]);
    $wanted = WantedRequest::factory()->create(['user_id' => $this->buyer->id]);
    $this->buyer->notify(new WantedListingPosted($wanted, $listing));
    $this->buyer->notify(new ListingExpiringSoon($listing));

    $this->actingAs($this->buyer)->get(route('notifications.index'))
        ->assertOk()->assertSee('New match for your wanted request')->assertSee('A listing is about to expire')->assertSee('Desk lamp');
});

it('keeps guests out and shows the bell count in the navbar', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));

    alertFor($this->buyer, 'Something new');
    $this->actingAs($this->buyer)->get(route('home'))->assertOk()->assertSee('1 unread notification');
});
