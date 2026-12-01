<?php

use App\Events\LiveUpdate;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Models\WantedRequest;
use App\Notifications\WantedListingPosted;
use App\Services\ListingService;
use App\Services\OfferService;
use App\Services\OrderService;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;

/* Live updates over Reverb: who is told what when something changes (F1-F4, F6-F10, F21). */

beforeEach(function () {
    $this->events = Event::getFacadeRoot(); // the real dispatcher, for the test that really broadcasts
    Event::fake([LiveUpdate::class]);
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
});

/** The LiveUpdate events sent on this channel name ("private-App.Models.User.5", "listings.3", "board"). */
function liveOn(string $channel): array
{
    return Event::dispatched(LiveUpdate::class, fn (LiveUpdate $e) => collect($e->broadcastOn())->contains(fn ($c) => $c->name === $channel))
        ->map(fn (array $args) => $args[0]->broadcastWith())->values()->all();
}

function userChannel(User $user): string
{
    return 'private-App.Models.User.'.$user->id;
}

it('tells the buyer about a counter offer, with fresh navbar counts', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id, 'price' => 1200, 'title' => 'Calculus book']);
    $offer = app(OfferService::class)->make($this->buyer, $listing, 90000);

    app(OfferService::class)->counter($offer, $this->seller, 105000);

    $toBuyer = liveOn(userChannel($this->buyer));
    expect($toBuyer)->toHaveCount(1)
        ->and($toBuyer[0]['message'])->toBe('Mehjabin Seller countered with Tk 1,050 for Calculus book.')
        ->and($toBuyer[0]['topics'])->toBe(['offers', 'listing:'.$listing->id])
        ->and($toBuyer[0]['counts']['offers'])->toBe(1)
        ->and($toBuyer[0]['url'])->toBe('/offers'); // relative: works from a phone, and from the scheduler (APP_URL)
    expect(liveOn(userChannel($this->seller))[0]['message'])->toBe('Rafi Buyer offered Tk 900 for Calculus book.');
});

it('tells the buyer the order was confirmed, and anyone viewing its listings', function () {
    $order = orderBetween($this->buyer, $this->seller);

    app(OrderService::class)->confirm($order, $this->seller);

    $toBuyer = liveOn(userChannel($this->buyer));
    expect($toBuyer[0]['message'])->toBe("Mehjabin Seller confirmed {$order->number}. Your handover code is ready.")
        ->and($toBuyer[0]['topics'])->toBe(['order:'.$order->number, 'orders']);
    expect(liveOn(userChannel($this->seller))[0]['message'])->toBeNull() // the seller did it; their other tabs just refresh
        ->and(liveOn(userChannel($this->seller))[0]['counts']['orders'])->toBe(0);
    expect(liveOn('listings.'.$order->items->first()->listing_id))->toHaveCount(1);
});

it('tells viewers when a listing is withdrawn, and the board when one is posted', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id]);
    app(ListingService::class)->withdraw($listing, $this->seller);

    expect(liveOn('listings.'.$listing->id))->toBe([['part' => 'listing']]);

    app(ListingService::class)->create($this->seller, [
        'type' => 'sale', 'title' => 'Desk lamp', 'description' => 'Works fine, warm light.', 'price' => 400,
        'category_id' => Category::factory()->create()->id, 'condition' => 'good',
    ], []);

    expect(liveOn('board'))->toHaveCount(1);
});

it('tells the seller about a new question, and viewers that the questions changed', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id, 'title' => 'Desk lamp']);

    $this->actingAs($this->buyer)->post(route('questions.store', $listing), ['body' => 'Does it come with a bulb?'])->assertRedirect();

    expect(liveOn('listings.'.$listing->id))->toBe([['part' => 'questions']])
        ->and(liveOn(userChannel($this->seller))[0]['message'])->toBe('Rafi Buyer asked about Desk lamp: "Does it come with a bulb?"');
});

it('counts a new wanted match on the navbar as it arrives', function () {
    $listing = Listing::factory()->create(['user_id' => $this->seller->id, 'title' => 'Desk lamp']);
    $wanted = WantedRequest::factory()->create(['user_id' => $this->buyer->id]);

    $this->buyer->notify(new WantedListingPosted($wanted, $listing));

    $toBuyer = liveOn(userChannel($this->buyer));
    expect($toBuyer[0]['message'])->toBe('New match for your wanted request: Desk lamp')
        ->and($toBuyer[0]['counts']['wanted'])->toBe(1);
});

it('still saves the change when Reverb is not running', function () {
    Event::swap($this->events); // LiveUpdate really broadcasts here, through a broadcaster that always fails
    Model::setEventDispatcher($this->events);
    Broadcast::extend('down', fn () => new class extends Broadcaster
    {
        public function auth($request) {}

        public function validAuthenticationResponse($request, $result) {}

        public function broadcast(array $channels, $event, array $payload = [])
        {
            throw new BroadcastException('Reverb is not running');
        }
    });
    config(['broadcasting.default' => 'down', 'broadcasting.connections.down' => ['driver' => 'down']]);
    Exceptions::fake();
    $order = orderBetween($this->buyer, $this->seller);

    app(OrderService::class)->confirm($order, $this->seller);

    expect($order->fresh()->status->value)->toBe('confirmed');
    Exceptions::assertReported(BroadcastException::class); // logged for us, not shown to the student
});
