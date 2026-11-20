{{-- Fragment for an add that failed input validation (e.g. the listing was deleted): the message plus the count. --}}
<p data-cart-error hidden>{{ $message }}</p>
@include('cart.partials.count', ['cartCount' => $cartCount])
