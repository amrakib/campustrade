<?php

use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Models\User;

/* F21: the Q&A section on a listing's page, for each kind of viewer. */

it('shows questions and answers to a guest, with a log in prompt', function () {
    $question = ListingQuestion::factory()->answered()->create();

    $this->get(route('listings.show', $question->listing))
        ->assertOk()
        ->assertSee('Questions about this item')
        ->assertSee($question->body)
        ->assertSee($question->answer)
        ->assertSee('Log in to ask the seller')
        ->assertDontSee('name="body"', false);
});

it('gives a student the ask form', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))
        ->assertOk()
        ->assertSee('name="body"', false)
        ->assertSee('No questions yet.');
});

it('gives the seller an answer box instead of the ask form', function () {
    $question = ListingQuestion::factory()->create();

    $this->actingAs($question->listing->seller)->get(route('listings.show', $question->listing))
        ->assertOk()
        ->assertSee('name="answer"', false)
        ->assertDontSee('name="body"', false);
});

it('keeps old questions on a sold listing but closes it to new ones', function () {
    $listing = Listing::factory()->sold()->create();
    $question = ListingQuestion::factory()->for($listing)->create();

    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))
        ->assertOk()
        ->assertSee($question->body)
        ->assertSee('This listing is closed to new questions.')
        ->assertDontSee('name="body"', false);
});

it('shows a question as text, never as HTML', function () {
    $question = ListingQuestion::factory()->create(['body' => '<script>alert(1)</script>']);

    $this->get(route('listings.show', $question->listing))
        ->assertOk()
        ->assertSee('<script>alert(1)</script>')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows only the asker\'s first name', function () {
    $asker = User::factory()->create(['name' => 'Sadia Islam']);
    $question = ListingQuestion::factory()->for($asker, 'asker')->create();

    $this->get(route('listings.show', $question->listing))
        ->assertOk()
        ->assertSee('Sadia')
        ->assertDontSee('Islam');
});

it('keeps the questions of a withdrawn listing hidden from others', function () {
    $listing = Listing::factory()->create(['status' => 'withdrawn']);
    ListingQuestion::factory()->for($listing)->create();

    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertNotFound();
});

it('ties each answer box and delete button to its question for screen readers', function () {
    $question = ListingQuestion::factory()->create();

    $this->actingAs($question->listing->seller)->get(route('listings.show', $question->listing))
        ->assertOk()
        ->assertSee('id="question-'.$question->id.'-text"', false)
        ->assertSee('aria-describedby="question-'.$question->id.'-text"', false);
});

it('loads the questions in the listing controller, not the view', function () {
    $question = ListingQuestion::factory()->create();

    $this->get(route('listings.show', $question->listing))->assertOk()
        ->assertViewHas('listing', fn ($listing) => $listing->relationLoaded('questions')
            && $listing->questions->first()->relationLoaded('asker')
            && $listing->questions->first()->relationLoaded('listing'));
});
