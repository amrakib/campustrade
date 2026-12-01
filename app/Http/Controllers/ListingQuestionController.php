<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerQuestionRequest;
use App\Http\Requests\AskQuestionRequest;
use App\Models\Listing;
use App\Models\ListingQuestion;
use App\Services\LiveUpdates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** F21: asking, answering and deleting public questions on a listing. Rules live in ListingQuestionPolicy. */
class ListingQuestionController extends Controller
{
    public function __construct(private readonly LiveUpdates $live) {}

    public function store(AskQuestionRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('ask', [ListingQuestion::class, $listing]);

        $listing->questions()->make(['body' => $request->validated('body')])
            ->asker()->associate($request->user())
            ->save();

        // Live: the seller hears about it, and everyone viewing the listing sees it appear.
        $body = Str::limit($request->validated('body'), 80);
        $this->live->user($listing->seller, ['questions:'.$listing->id], "{$request->user()->name} asked about {$listing->title}: \"{$body}\"", route('listings.show', $listing).'#questions');
        $this->live->listings([$listing->id], 'questions');

        return $this->backTo($listing, 'Question posted.');
    }

    public function answer(AnswerQuestionRequest $request, ListingQuestion $question): RedirectResponse
    {
        Gate::authorize('answer', $question);

        $question->forceFill(['answer' => $request->validated('answer'), 'answered_at' => now()])->save();

        $listing = $question->listing;
        $this->live->user($question->asker, ['questions:'.$listing->id], "{$request->user()->name} answered your question about {$listing->title}.", route('listings.show', $listing).'#questions');
        $this->live->listings([$listing->id], 'questions');

        return $this->backTo($question->listing, 'Answer saved.');
    }

    public function destroy(ListingQuestion $question): RedirectResponse
    {
        Gate::authorize('delete', $question);

        $question->delete();
        $this->live->listings([$question->listing_id], 'questions');

        return $this->backTo($question->listing, 'Question deleted.');
    }

    private function backTo(Listing $listing, string $status): RedirectResponse
    {
        return redirect()->to(route('listings.show', $listing).'#questions')->with('status', $status);
    }
}
