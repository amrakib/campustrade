<?php

use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/* F21: a public question on a listing, with the seller's answer on the same row. */

it('belongs to a listing and an asker', function () {
    $question = ListingQuestion::factory()->create();

    expect($question->listing)->toBeInstanceOf(Listing::class)
        ->and($question->asker)->toBeInstanceOf(User::class)
        ->and($question->listing->questions->modelKeys())->toBe([$question->id])
        ->and($question->isAnswered())->toBeFalse()
        ->and(ListingQuestion::factory()->answered()->create()->isAnswered())->toBeTrue();
});

it('rejects an answer without answered_at', function () {
    $question = ListingQuestion::factory()->create();

    DB::table('listing_questions')->where('id', $question->id)->update(['answer' => 'Yes', 'answered_at' => null]);
})->throws(QueryException::class);

it('goes away with its listing', function () {
    $question = ListingQuestion::factory()->create();

    $question->listing->delete();

    expect(ListingQuestion::find($question->id))->toBeNull();
});

it('can be the subject of a report or notification (morph map)', function () {
    expect(ListingQuestion::factory()->create()->getMorphClass())->toBe('listing_question');
});
