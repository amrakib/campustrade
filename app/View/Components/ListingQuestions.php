<?php

namespace App\View\Components;

use App\Models\Listing;
use App\Models\ListingQuestion;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/** F21: the public Q&A under a listing. Loads its own questions so the listing controller stays untouched. */
class ListingQuestions extends Component
{
    /** @var Collection<int, ListingQuestion> */
    public Collection $questions;

    public function __construct(public Listing $listing)
    {
        // shortcut: no pagination; add it if a listing ever gets more than about 50 questions.
        $this->questions = $listing->questions()->with('asker')->latest()->get()
            ->each->setRelation('listing', $listing); // the policy reads the listing; no need to load it again
    }

    public function render(): View
    {
        return view('components.listing-questions');
    }
}
