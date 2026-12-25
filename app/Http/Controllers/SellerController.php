<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

/** F18: a seller's public page: trust score and the reviews behind it. Open to guests, like listings. */
class SellerController extends Controller
{
    public function show(User $user): View
    {
        abort_if($user->isAdmin(), 404);

        return view('sellers.show', [
            'seller' => $user,
            'reviews' => $user->reviewsReceived()->with('reviewer')->latest()->paginate(10),
        ]);
    }
}
