{{-- Fragment response for "Remove": the recalculated board, the navbar count, and a screen-reader announcement. --}}
@include('cart.partials.board', ['summary' => $summary])
@include('cart.partials.count', ['cartCount' => $cartCount])
<p data-announce hidden>Removed. {{ $summary->isEmpty() ? 'Your cart is empty.' : 'Total '.\App\Services\CartSummary::money($summary->total).'.' }}</p>
