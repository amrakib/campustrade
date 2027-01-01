<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'Your details are saved.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // F19: otherwise a suspended student could delete the account and sign up again with the same email.
        if ($user->isSuspended()) {
            return back()->withErrors(['password' => "A suspended account can't be deleted."], 'userDeletion');
        }

        // Log out first: logging out saves the user, which would re-create a deleted row.
        Auth::logout();

        try {
            DB::transaction(fn () => $user->delete()); // own savepoint, so a refused delete rolls back cleanly
        } catch (QueryException $e) {
            // 23503: payments and orders keep their user (restrictOnDelete), so money records survive.
            if ($e->getCode() !== '23503') {
                throw $e;
            }

            Auth::login($user);

            return back()->withErrors(['password' => "This account has payments or orders, so it can't be deleted."], 'userDeletion');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
