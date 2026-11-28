<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerQuestionRequest;
use App\Http\Requests\AskQuestionRequest;
use App\Models\Listing;
use App\Models\ListingQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** F21: asking, answering and deleting public questions on a listing. Rules live in ListingQuestionPolicy. */
class ListingQuestionController extends Controller
{
    public function store(AskQuestionRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('ask', [ListingQuestion::class, $listing]);

        $listing->questions()->make(['body' => $request->validated('body')])
            ->asker()->associate($request->user())
            ->save();

        return $this->backTo($listing, 'Question posted.');
    }

    public function answer(AnswerQuestionRequest $request, ListingQuestion $question): RedirectResponse
    {
        Gate::authorize('answer', $question);

        $question->forceFill(['answer' => $request->validated('answer'), 'answered_at' => now()])->save();

        return $this->backTo($question->listing, 'Answer saved.');
    }

    public function destroy(ListingQuestion $question): RedirectResponse
    {
        Gate::authorize('delete', $question);

        $question->delete();

        return $this->backTo($question->listing, 'Question deleted.');
    }

    private function backTo(Listing $listing, string $status): RedirectResponse
    {
        return redirect()->to(route('listings.show', $listing).'#questions')->with('status', $status);
    }
}
