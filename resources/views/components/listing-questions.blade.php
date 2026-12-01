@props(['listing'])
{{-- F21: public questions under a listing (loaded by ListingController::show). Students ask, only the seller answers. Rules: ListingQuestionPolicy. --}}
@php
    use App\Enums\ListingStatus;
    use App\Models\ListingQuestion;

    $field = 'block w-full rounded-[var(--radius-control)] border-2 border-ink bg-white px-3 py-2.5 leading-relaxed text-ink placeholder:text-ink-soft/80 focus:border-ink focus:outline-none focus:ring-0 focus:shadow-[0_0_0_3px_var(--color-cobalt)] aria-[invalid=true]:border-danger aria-[invalid=true]:bg-[#fff6f6]';
    $firstName = fn ($user) => Str::of($user->name)->before(' ');
    $answering = (int) old('answering');
    $questions = $listing->questions;
@endphp

<section id="questions" data-live="questions:{{ $listing->id }}" class="mx-auto max-w-6xl scroll-mt-24 px-4 pb-10 sm:px-6 md:pb-14 lg:px-8" aria-labelledby="questions-title">
    {{-- Same columns as the listing above, so this card lines up under "About this item". --}}
    <div class="grid lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-8">
        <div class="plate min-w-0 px-5 py-5 sm:px-6">
            <h2 id="questions-title" class="text-lg font-bold">
                Questions about this item <span class="numerals font-semibold text-ink-soft">({{ $questions->count() }})</span>
            </h2>

            @can('ask', [ListingQuestion::class, $listing])
                <form method="POST" action="{{ route('questions.store', $listing) }}" class="mt-4">
                    @csrf
                    <label for="question-body" class="sr-only">Your question for the seller</label>
                    <textarea id="question-body" name="body" rows="2" minlength="3" maxlength="500" required
                              aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}" @error('body') aria-describedby="question-body-error" @enderror
                              placeholder="Ask the seller about this item" class="{{ $field }}">{{ old('body') }}</textarea>
                    <x-input-error id="question-body-error" :messages="$errors->get('body')" class="mt-2" />
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-ink-soft">Everyone can see questions and answers.</p>
                        <button type="submit" class="btn-paint btn-plate">Ask</button>
                    </div>
                </form>
            @elseif ($listing->status !== ListingStatus::Active)
                <p class="mt-3 text-sm text-ink-soft">This listing is closed to new questions.</p>
            @else
                @guest
                    <p class="mt-3 text-sm"><a href="{{ route('login') }}" class="link-paint font-semibold text-cobalt underline">Log in to ask the seller</a></p>
                @endguest
            @endcan

            @if ($questions->isEmpty())
                <p class="mt-4 text-ink-soft">No questions yet.@can('ask', [ListingQuestion::class, $listing]) Ask the seller anything about this item.@endcan</p>
            @else
                <ul class="mt-5 divide-y-2 divide-dashed divide-tin-deep border-t-2 border-dashed border-tin-deep">
                    @foreach ($questions as $question)
                        <li class="py-4" id="question-{{ $question->id }}">
                            <p class="text-sm text-ink-soft">
                                <span class="font-semibold text-ink">{{ $firstName($question->asker) }}</span>
                                · <time datetime="{{ $question->created_at->toIso8601String() }}">{{ $question->created_at->diffForHumans() }}</time>
                            </p>
                            <p id="question-{{ $question->id }}-text" class="mt-1 max-w-[65ch] whitespace-pre-line break-words font-semibold">{{ $question->body }}</p>

                            @if ($question->isAnswered())
                                <div class="mt-3 rounded-[var(--radius-control)] border-2 border-ink bg-tin px-3.5 py-2.5 sm:ml-5">
                                    <p class="text-sm text-ink-soft">
                                        <span class="font-semibold text-ink">Seller</span>
                                        · <time datetime="{{ $question->answered_at->toIso8601String() }}">{{ $question->answered_at->diffForHumans() }}</time>
                                    </p>
                                    <p class="mt-1 max-w-[65ch] whitespace-pre-line break-words">{{ $question->answer }}</p>
                                </div>
                            @else
                                <p class="mt-2 text-sm text-ink-soft">Not answered yet.</p>
                            @endif

                            @can('answer', $question)
                                @php $hasError = $answering === $question->id && $errors->has('answer'); @endphp
                                <details class="group mt-3 sm:ml-5" @if (! $question->isAnswered() || $hasError) open @endif>
                                    <summary class="link-paint w-fit cursor-pointer text-sm font-semibold text-cobalt underline group-open:hidden">Edit answer</summary>
                                    <form method="POST" action="{{ route('questions.answer', $question) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="answering" value="{{ $question->id }}">
                                        <label for="answer-{{ $question->id }}" class="sr-only">Your answer</label>
                                        <textarea id="answer-{{ $question->id }}" name="answer" rows="2" maxlength="1000" required
                                                  aria-invalid="{{ $hasError ? 'true' : 'false' }}" aria-describedby="question-{{ $question->id }}-text{{ $hasError ? ' answer-'.$question->id.'-error' : '' }}"
                                                  placeholder="Answer for everyone to see" class="{{ $field }}">{{ $answering === $question->id ? old('answer') : $question->answer }}</textarea>
                                        @if ($hasError)
                                            <x-input-error id="answer-{{ $question->id }}-error" :messages="$errors->get('answer')" class="mt-2" />
                                        @endif
                                        <button type="submit" class="btn-paint btn-plate mt-3 !min-h-0 !px-3 !py-1 text-sm">Save answer</button>
                                    </form>
                                </details>
                            @endcan

                            @can('delete', $question)
                                <form method="POST" action="{{ route('questions.destroy', $question) }}" class="mt-2" onsubmit="return confirm('Delete this question?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-describedby="question-{{ $question->id }}-text" class="link-paint link-paint-danger text-sm font-semibold text-ink-soft underline">Delete question</button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
