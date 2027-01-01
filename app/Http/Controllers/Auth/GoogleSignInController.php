<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * Sign in with Google. A university Google account (BRACU's g.bracu.ac.bd runs on Google) proves the student owns
 * the address, so the account is verified at once. Other domains and personal Gmail are refused, as at sign-up.
 */
class GoogleSignInController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return $this->google()->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $google = $this->google()->user();
        } catch (InvalidStateException|GuzzleException) {
            // Backed out at Google, or the sign-in expired: nothing to save.
            return redirect()->route('login')->withErrors(['email' => "Google sign-in didn't finish. Try again, or log in with your email."]);
        }

        $email = Str::lower((string) $google->getEmail());
        if (($google->user['email_verified'] ?? false) !== true || ! User::hasUniversityEmail($email)) {
            return redirect()->route('login')->withErrors(['email' => 'Sign in with your university Google account (like name@g.bracu.ac.bd).']);
        }

        // An existing verified account keeps its name and password; a new one gets a random password ("Forgot it?" sets one).
        $user = User::createOrFirst(['email' => $email], [
            'name' => $google->getName() ?: Str::before($email, '@'),
            'password' => Hash::make(Str::random(40)),
        ]);
        if (! $user->hasVerifiedEmail()) {
            // Google has just shown they own this address. Whoever signed up with it before never did, so their password must stop working.
            $user->forceFill(['password' => Hash::make(Str::random(40)), 'remember_token' => null])->save();
            $user->markEmailAsVerified();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** @return AbstractProvider */
    private function google()
    {
        return Socialite::driver('google')->redirectUrl(route('auth.google.callback'));
    }
}
