{{-- A reported thing in one line. $target is a Listing, a User or null (deleted). --}}
@if ($target instanceof \App\Models\Listing)
    <span class="font-semibold">Listing: {{ $target->title }}</span>
@elseif ($target instanceof \App\Models\User)
    <span class="font-semibold">Student: {{ $target->name }}</span>
@else
    <span class="font-semibold text-ink-soft">No longer exists</span>
@endif
