<?php

use App\Events\LiveUpdate;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatService;
use App\Services\NavCounts;
use Illuminate\Support\Facades\Event;

/* F16 Real-time messaging: starting a thread, who may read it, sending, live nudges, unread counts. */

beforeEach(function () {
    $this->listing = Listing::factory()->create(['title' => 'Desk lamp']);
    $this->seller = $this->listing->seller;
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
});

/** A thread between the buyer and the seller on the listing. */
function thread(?User $buyer = null, ?Listing $listing = null): Conversation
{
    return Conversation::factory()->create([
        'listing_id' => ($listing ?? test()->listing)->id,
        'buyer_id' => ($buyer ?? test()->buyer)->id,
    ]);
}

/** The LiveUpdate payloads sent on a student's private channel. */
function chatNudges(User $user): array
{
    $channel = 'private-App.Models.User.'.$user->id;

    return Event::dispatched(LiveUpdate::class, fn (LiveUpdate $e) => collect($e->broadcastOn())->contains(fn ($c) => $c->name === $channel))
        ->map(fn (array $args) => $args[0]->broadcastWith())->values()->all();
}

// ---- Starting a thread -------------------------------------------------------------------------------------

it('starts a thread from the listing, once per student', function () {
    $response = $this->actingAs($this->buyer)->post(route('conversations.start', $this->listing));

    $conversation = Conversation::sole();
    $response->assertRedirect(route('conversations.show', $conversation));
    expect($conversation->buyer_id)->toBe($this->buyer->id)->and($conversation->seller_id)->toBe($this->seller->id);

    $this->actingAs($this->buyer)->post(route('conversations.start', $this->listing))
        ->assertRedirect(route('conversations.show', $conversation));
    expect(Conversation::count())->toBe(1);
});

it('does not let a seller message themselves', function () {
    $this->actingAs($this->seller)->post(route('conversations.start', $this->listing))->assertForbidden();

    expect(Conversation::count())->toBe(0);
});

it('does not start a thread on a listing that is off the board, but keeps an old one open', function () {
    $this->listing->forceFill(['status' => 'withdrawn'])->save();
    $this->actingAs($this->buyer)->post(route('conversations.start', $this->listing))->assertForbidden();

    $existing = thread();
    $this->actingAs($this->buyer)->post(route('conversations.start', $this->listing))
        ->assertRedirect(route('conversations.show', $existing));
});

it('shows "Message seller" to other students only', function () {
    $this->actingAs($this->buyer)->get(route('listings.show', $this->listing))->assertOk()->assertSee('Message seller');
    $this->actingAs($this->seller)->get(route('listings.show', $this->listing))->assertOk()->assertDontSee('Message seller');

    $this->post('/logout');
    $this->get(route('listings.show', $this->listing))->assertOk()->assertDontSee('Message seller');
});

// ---- Who can read and write --------------------------------------------------------------------------------

it('keeps outsiders out of a thread', function () {
    $conversation = thread();
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $this->buyer->id, 'body' => 'Private words']);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->get(route('conversations.show', $conversation))->assertForbidden();
    $this->actingAs($outsider)->post(route('messages.store', $conversation), ['body' => 'Hi'])->assertForbidden();

    expect(Message::count())->toBe(1);
});

it('lets both students open the thread', function () {
    $conversation = thread();

    $this->actingAs($this->buyer)->get(route('conversations.show', $conversation))->assertOk();
    $this->actingAs($this->seller)->get(route('conversations.show', $conversation))->assertOk();
});

it('sends students who are signed out to log in, and unverified ones to verify', function () {
    $this->get(route('conversations.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('conversations.index'))->assertRedirect(route('verification.notice'));
});

it('stops a suspended student from writing', function () {
    $suspended = User::factory()->suspended()->create();
    $conversation = thread($suspended);

    $this->actingAs($suspended)->post(route('messages.store', $conversation), ['body' => 'Hello'])->assertForbidden();

    expect(Message::count())->toBe(0);
});

// ---- Sending -----------------------------------------------------------------------------------------------

it('saves a message, trimmed, and bumps the thread', function () {
    $conversation = thread();
    $conversation->forceFill(['last_message_at' => null])->save();

    $this->actingAs($this->buyer)->post(route('messages.store', $conversation), ['body' => "  Is it still available?  \n"])
        ->assertRedirect(route('conversations.show', $conversation));

    $message = Message::sole();
    expect($message->body)->toBe('Is it still available?')
        ->and($message->sender_id)->toBe($this->buyer->id)
        ->and($message->conversation_id)->toBe($conversation->id)
        ->and($message->read_at)->toBeNull()
        ->and($conversation->fresh()->last_message_at)->not->toBeNull();
});

it('refuses an empty or oversized message', function (string $body) {
    $conversation = thread();

    $this->actingAs($this->buyer)->post(route('messages.store', $conversation), ['body' => $body])->assertSessionHasErrors('body');

    expect(Message::count())->toBe(0);
})->with([
    'empty' => [''],
    'only spaces' => ['    '],
    'too long' => [str_repeat('a', 1001)],
]);

it('shows the thread in order, with my messages and theirs', function () {
    $conversation = thread();
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $this->buyer->id, 'body' => 'First hello']);
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $this->seller->id, 'body' => 'Second reply']);

    $this->actingAs($this->buyer)->get(route('conversations.show', $conversation))
        ->assertOk()->assertSeeInOrder(['First hello', 'Second reply'])->assertSee('data-live="chat:'.$conversation->id.'"', false);
});

// ---- Live --------------------------------------------------------------------------------------------------

it('tells the other student live, with a preview and a fresh unread count', function () {
    Event::fake([LiveUpdate::class]);
    $conversation = thread();

    $this->actingAs($this->buyer)->post(route('messages.store', $conversation), ['body' => 'Is it still available?']);

    $toSeller = chatNudges($this->seller);
    expect($toSeller)->toHaveCount(1)
        ->and($toSeller[0]['message'])->toBe('Rafi Buyer: Is it still available?')
        ->and($toSeller[0]['topics'])->toBe(['chat:'.$conversation->id, 'chats'])
        ->and($toSeller[0]['counts']['messages'])->toBe(1)
        ->and($toSeller[0]['url'])->toBe('/messages/'.$conversation->id);

    // The sender's other tabs refresh quietly: no note for what they just wrote.
    expect(chatNudges($this->buyer)[0]['message'])->toBeNull();
});

it('still saves the message when Reverb is down', function () {
    // The default test broadcaster is "null"; LiveUpdates also swallows a broadcaster that throws (see LiveUpdatesTest).
    $conversation = thread();

    app(ChatService::class)->send($conversation, $this->buyer, 'Hello');

    expect(Message::count())->toBe(1);
});

// ---- Unread ------------------------------------------------------------------------------------------------

it('marks what the other student wrote as read when the thread is opened', function () {
    $conversation = thread();
    Message::factory()->count(2)->create(['conversation_id' => $conversation->id, 'sender_id' => $this->buyer->id]);
    expect(app(NavCounts::class)->for($this->seller)['messages'])->toBe(2);

    $this->actingAs($this->seller)->get(route('conversations.show', $conversation))->assertOk();

    expect(Message::whereNull('read_at')->count())->toBe(0)
        ->and(app(NavCounts::class)->for($this->seller)['messages'])->toBe(0);
});

it('does not mark my own messages read when I open the thread', function () {
    $conversation = thread();
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $this->buyer->id]);

    $this->actingAs($this->buyer)->get(route('conversations.show', $conversation))->assertOk();

    expect(Message::whereNull('read_at')->count())->toBe(1);
});

it('shows "Seen" once the other student has read my last message', function () {
    $conversation = thread();
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $this->buyer->id, 'body' => 'Hello there']);

    $this->actingAs($this->buyer)->get(route('conversations.show', $conversation))->assertDontSee('Seen');
    $this->actingAs($this->seller)->get(route('conversations.show', $conversation))->assertOk();
    $this->actingAs($this->buyer)->get(route('conversations.show', $conversation))->assertSee('Seen');
});

it('keeps one alert per unread thread, and a new one after it was read', function () {
    $conversation = thread();
    $chat = app(ChatService::class);

    $chat->send($conversation, $this->buyer, 'First');
    $chat->send($conversation, $this->buyer, 'Second');

    $alert = $this->seller->notifications()->first();
    expect($this->seller->notifications()->count())->toBe(1)
        ->and($alert->data['kind'])->toBe('message')
        ->and($alert->data['key'])->toBe('conversation:'.$conversation->id)
        ->and($alert->data['title'])->toBe('New message from Rafi Buyer');

    $chat->markRead($conversation, $this->seller);
    expect($this->seller->unreadNotifications()->count())->toBe(0);

    $chat->send($conversation, $this->buyer, 'Third');
    expect($this->seller->notifications()->count())->toBe(2)->and($this->seller->unreadNotifications()->count())->toBe(1);
});

// ---- Inbox -------------------------------------------------------------------------------------------------

it('lists my threads with their last message and unread count, and nobody else\'s', function () {
    $mine = thread();
    Message::factory()->create(['conversation_id' => $mine->id, 'sender_id' => $this->seller->id, 'body' => 'Yes, still here']);

    $stranger = Conversation::factory()->create(['listing_id' => Listing::factory()->create(['title' => 'Secret bike'])->id]);
    Message::factory()->create(['conversation_id' => $stranger->id]);

    // A thread nobody has written in yet stays out of the inbox.
    thread($this->buyer, Listing::factory()->create(['title' => 'Quiet kettle']));

    $this->actingAs($this->buyer)->get(route('conversations.index'))
        ->assertOk()
        ->assertSee('Desk lamp')->assertSee('Yes, still here')->assertSee('1 unread message')
        ->assertDontSee('Secret bike')->assertDontSee('Quiet kettle');
});

it('says so when there are no messages', function () {
    $this->actingAs($this->buyer)->get(route('conversations.index'))->assertOk()->assertSee('No messages yet.');
});

it('shows the unread count in the navbar', function () {
    $conversation = thread();
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $this->buyer->id]);

    $this->actingAs($this->seller)->get(route('home'))->assertOk()->assertSee('1 unread message');
});

it('splits the inbox into buying and selling, and marks my own last line', function () {
    $mySale = Listing::factory()->create(['user_id' => $this->buyer->id, 'title' => 'Bike helmet']);
    $buying = thread();                                            // Rafi buys the desk lamp
    $selling = thread(User::factory()->create(), $mySale);        // someone buys Rafi's helmet
    app(ChatService::class)->send($buying, $this->buyer, 'Is the lamp still here?');
    app(ChatService::class)->send($selling, $selling->buyer, 'Helmet size?');

    $this->actingAs($this->buyer)->get(route('conversations.index', ['tab' => 'buying']))
        ->assertOk()->assertSee('Desk lamp')->assertDontSee('Bike helmet')->assertSee('You:');
    $this->actingAs($this->buyer)->get(route('conversations.index', ['tab' => 'selling']))
        ->assertOk()->assertSee('Bike helmet')->assertDontSee('Desk lamp')->assertSee('Selling to');
    $this->actingAs($this->buyer)->get(route('conversations.index'))
        ->assertOk()->assertSee('Desk lamp')->assertSee('Bike helmet');
});
