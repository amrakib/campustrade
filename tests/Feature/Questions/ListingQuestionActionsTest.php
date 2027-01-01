<?php

use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Models\User;

/* F21: who may ask, answer and delete questions on a listing. */

function ask(?User $user, Listing $listing, string $body = 'Is the charger included?')
{
    $request = $user ? test()->actingAs($user) : test();

    return $request->post(route('questions.store', $listing), ['body' => $body]);
}

it('lets a student ask on an active listing', function () {
    $listing = Listing::factory()->create();
    $student = User::factory()->create();

    ask($student, $listing)->assertRedirect(route('listings.show', $listing).'#questions');

    expect($listing->questions()->sole())
        ->asker_id->toBe($student->id)
        ->body->toBe('Is the charger included?');
});

it('does not let the seller, an admin or a suspended student ask', function (string $who) {
    $listing = Listing::factory()->create();
    $user = match ($who) {
        'seller' => $listing->seller,
        'admin' => User::factory()->admin()->create(),
        'suspended' => User::factory()->suspended()->create(),
    };

    ask($user, $listing)->assertForbidden();
    expect($listing->questions()->count())->toBe(0);
})->with(['seller', 'admin', 'suspended']);

it('sends a guest to log in', function () {
    ask(null, Listing::factory()->create())->assertRedirect(route('login'));
});

it('closes a listing to questions once it is not on sale', function (string $state) {
    $listing = Listing::factory()->{$state}()->create();

    ask(User::factory()->create(), $listing)->assertForbidden();
})->with(['sold', 'expired', 'reserved']);

it('checks the length of a question', function (string $body) {
    ask(User::factory()->create(), Listing::factory()->create(), $body)->assertSessionHasErrors('body');
})->with(['spaces only' => '   ', 'too short' => 'ab', 'too long' => str_repeat('a', 501)]);

it('lets the seller answer and edit the answer', function () {
    $question = ListingQuestion::factory()->create();
    $seller = $question->listing->seller;

    $this->actingAs($seller)->put(route('questions.answer', $question), ['answer' => 'Yes, with the box.'])
        ->assertRedirect(route('listings.show', $question->listing).'#questions');
    $first = $question->fresh();
    expect($first->answer)->toBe('Yes, with the box.')->and($first->answered_at)->not->toBeNull();

    $this->travel(1)->minute();
    $this->actingAs($seller)->put(route('questions.answer', $question), ['answer' => 'Yes, box and charger.']);
    $edited = $question->fresh();
    expect($edited->answer)->toBe('Yes, box and charger.')
        ->and($edited->answered_at->gt($first->answered_at))->toBeTrue();
});

it('lets nobody but the seller answer', function (string $who) {
    $question = ListingQuestion::factory()->create();
    $user = match ($who) {
        'asker' => $question->asker,
        'other student' => User::factory()->create(),
        'suspended seller' => tap($question->listing->seller, fn (User $seller) => $seller->forceFill(['suspended_at' => now()])->save()),
    };

    $this->actingAs($user)->put(route('questions.answer', $question), ['answer' => 'Sure'])->assertForbidden();
    expect($question->fresh()->answer)->toBeNull();
})->with(['asker', 'other student', 'suspended seller']);

it('checks the length of an answer', function () {
    $question = ListingQuestion::factory()->create();

    $this->actingAs($question->listing->seller)
        ->put(route('questions.answer', $question), ['answer' => str_repeat('a', 1001)])
        ->assertSessionHasErrors('answer');
});

it('lets the asker or the seller delete a question', function (string $who) {
    $question = ListingQuestion::factory()->create();
    $user = $who === 'asker' ? $question->asker : $question->listing->seller;

    $this->actingAs($user)->delete(route('questions.destroy', $question))
        ->assertRedirect(route('listings.show', $question->listing).'#questions');
    expect(ListingQuestion::find($question->id))->toBeNull();
})->with(['asker', 'seller']);

it('does not let another student delete a question', function () {
    $question = ListingQuestion::factory()->create();

    $this->actingAs(User::factory()->create())->delete(route('questions.destroy', $question))->assertForbidden();
    expect(ListingQuestion::find($question->id))->not->toBeNull();
});

it('gives 404 when answering a question that was deleted', function () {
    $question = ListingQuestion::factory()->create();
    $seller = $question->listing->seller;
    $question->delete();

    $this->actingAs($seller)->put(route('questions.answer', $question), ['answer' => 'Yes'])->assertNotFound();
});

it('brings a rejected question back to the questions section', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->create())->from(route('listings.show', $listing))
        ->post(route('questions.store', $listing), ['body' => '   '])
        ->assertRedirect(route('listings.show', $listing).'#questions');
});

it('brings a rejected answer back to its question', function () {
    $question = ListingQuestion::factory()->create();

    $this->actingAs($question->listing->seller)->from(route('listings.show', $question->listing))
        ->put(route('questions.answer', $question), ['answer' => '   '])
        ->assertSessionHasErrors('answer')
        ->assertRedirect(route('listings.show', $question->listing).'#question-'.$question->id);
});

it('leaves the seller and then the asker an alert, in case they are offline', function () {
    $listing = Listing::factory()->create(['title' => 'Desk lamp']);
    $student = User::factory()->create();

    ask($student, $listing);
    $this->actingAs($listing->seller)->put(route('questions.answer', $listing->questions()->sole()), ['answer' => 'Yes, it is.']);

    expect($listing->seller->notifications()->sole()->data['title'])->toBe('New question')
        ->and($student->notifications()->sole()->data['title'])->toBe('Your question was answered');
});
