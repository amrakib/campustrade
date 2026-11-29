{{--
    Navbar cart count. The desktop copy has the id the server swaps; phone copies mirror it (data-cart-count).
    The hidden text makes the count part of the cart link's name for screen readers.
    On phones it sits on the icon's top edge so it stays on screen under the shorter navbar.
--}}
@php $mirror = $mirror ?? false; @endphp
<span @unless ($mirror) id="cart-count" data-swap @endunless data-cart-count
      class="cart-count numerals absolute {{ $mirror ? '-right-2 top-0' : '-right-2 -top-1.5' }} grid min-w-5 place-items-center rounded-full border-2 border-ink bg-marigold px-1 text-xs font-extrabold text-ink {{ $cartCount > 0 ? '' : 'hidden' }}">{{ $cartCount }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('item', $cartCount) }} in cart</span></span>
