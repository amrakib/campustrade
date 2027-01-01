{{--
    F18: the review of a completed order, a returned rental or a completed session. Everyone on it sees the review once posted; until
    then the reviewer gets the form. Needs:
      $reviewable  the order, rental or service booking, with ->review and ->review.reviewer loaded
      $reviewerId  the id of the student who may write the review (the buyer, renter or student)
      $reviewed    the student being reviewed (the seller, owner or provider), loaded
      $action      the URL the form posts to
      $noun        "order", "rental" or "session"
--}}
@php
    $review = $reviewable->review;
    $field = 'block w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 leading-relaxed text-ink focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger';
@endphp
@if ($review)
    <div class="plate px-5 py-5" id="review">
        <h2 class="text-lg font-bold">Review</h2>
        <p class="mt-2 flex flex-wrap items-center gap-x-2 text-sm text-ink-soft">
            <x-stars :rating="$review->rating" size="size-5" />
            {{ $reviewerId === auth()->id() ? 'Your review' : Str::of($review->reviewer->name)->before(' ').' reviewed this '.$noun }}
            · {{ $review->created_at->format('j M Y') }}
        </p>
        @if ($review->comment)
            <p class="mt-3 whitespace-pre-line break-words">{{ $review->comment }}</p>
        @endif
    </div>
@else
    @can('review', $reviewable)
        <div class="plate px-5 py-5" id="review">
            <h2 class="text-lg font-bold">Rate {{ Str::of($reviewed->name)->before(' ') }}</h2>
            <p class="mt-1 text-sm text-ink-soft">Your review helps other students decide. You can review this {{ $noun }} once.</p>
            <form method="POST" action="{{ $action }}" class="mt-4 flex flex-col gap-4">
                @csrf
                <fieldset>
                    <legend class="mb-2 text-sm font-semibold">Your rating</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([1, 2, 3, 4, 5] as $n)
                            <label class="inline-flex cursor-pointer items-center gap-1 rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-1.5 font-bold transition-colors has-[:checked]:bg-marigold has-[:focus-visible]:shadow-[0_0_0_3px_var(--color-cobalt)]">
                                <input type="radio" name="rating" value="{{ $n }}" class="sr-only" @checked((int) old('rating') === $n) required>
                                <span class="numerals">{{ $n }}</span> <x-icon name="star" class="size-4 fill-marigold" />
                                <span class="sr-only">{{ Str::plural('star', $n) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('rating')" />
                </fieldset>
                <div>
                    <label for="review-comment" class="mb-1 block text-sm font-semibold">Comment (optional)</label>
                    <textarea id="review-comment" name="comment" rows="3" maxlength="500" placeholder="How did it go?"
                              aria-invalid="{{ $errors->has('comment') ? 'true' : 'false' }}" class="{{ $field }}">{{ old('comment') }}</textarea>
                    <x-input-error :messages="$errors->get('comment')" />
                </div>
                <button type="submit" class="btn-paint btn-marigold self-start">Post review</button>
            </form>
        </div>
    @endcan
@endif
