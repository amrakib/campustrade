{{-- Fragment response for "Add to cart": the button's new state, the navbar count, and a screen-reader announcement. --}}
<x-add-to-cart :listing="$listing" :in-cart="$inCart" :error="$error" />
@include('cart.partials.count', ['cartCount' => $cartCount])
@if ($inCart)
    <p data-announce hidden>Added to your cart. {{ $cartCount }} {{ \Illuminate\Support\Str::plural('item', $cartCount) }} in your cart.</p>
@endif
