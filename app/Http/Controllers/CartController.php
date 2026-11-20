<?php

namespace App\Http\Controllers;

use App\Exceptions\CartRefusal;
use App\Http\Requests\AddToCartRequest;
use App\Models\CartItem;
use App\Models\Listing;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * F6 Shopping Cart. Normal requests redirect back with a message; requests with
 * the header "X-Fragment: cart" get the updated HTML pieces to swap in place.
 */
class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(Request $request): View
    {
        return view('cart.index', ['summary' => $this->cart->summary($request->user())]);
    }

    public function store(AddToCartRequest $request): Response|RedirectResponse
    {
        $user = $request->user();
        $listing = Listing::query()->findOrFail($request->validated('listing_id'));

        try {
            $this->cart->add($user, $listing);
        } catch (CartRefusal $refusal) {
            if ($this->wantsFragment($request)) {
                return response()->view('cart.partials.added', [
                    'listing' => $listing,
                    'inCart' => false,
                    'error' => $refusal->getMessage(),
                    'cartCount' => $this->cart->count($user),
                ], 422);
            }

            throw ValidationException::withMessages(['listing_id' => $refusal->getMessage()]);
        }

        if ($this->wantsFragment($request)) {
            return response()->view('cart.partials.added', [
                'listing' => $listing,
                'inCart' => true,
                'error' => null,
                'cartCount' => $this->cart->count($user),
            ]);
        }

        return back()->with('status', 'Added to your cart.');
    }

    /**
     * Removing an item that is already gone (a double click, another tab) counts as done:
     * in-place requests get the current board back instead of a 404 page.
     */
    public function destroy(Request $request, int $cartItem): Response|RedirectResponse
    {
        $item = CartItem::query()->find($cartItem);

        if ($item) {
            Gate::authorize('delete', $item);
            $this->cart->remove($item);
        } elseif (! $this->wantsFragment($request)) {
            return back()->with('status', 'That item was already removed.');
        }

        if ($this->wantsFragment($request)) {
            return response()->view('cart.partials.board-response', [
                'summary' => $this->cart->summary($request->user()),
                'cartCount' => $this->cart->count($request->user()),
            ]);
        }

        return back()->with('status', 'Removed from your cart.');
    }

    private function wantsFragment(Request $request): bool
    {
        return $request->header('X-Fragment') === 'cart';
    }
}
