<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;

/* Sign in with Google: a university Google account proves the student owns the address, so no email link is needed. */

beforeEach(function () {
    config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
});

/** What Google hands back after the student picks an account. */
function googleSays(string $email, bool $verified = true, string $name = 'Rafi Ahmed'): void
{
    $user = (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => '1001', 'name' => $name, 'email' => $email]);
    Socialite::shouldReceive('driver->redirectUrl->user')->andReturn($user);
}

it('sends the student to Google to pick an account', function () {
    $this->get(route('auth.google'))->assertRedirectContains('accounts.google.com');
});

it('signs up a new student with their university Google account, already verified', function () {
    googleSays('rafi@g.bracu.ac.bd');

    $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'rafi@g.bracu.ac.bd')->sole();
    expect($user->name)->toBe('Rafi Ahmed')
        ->and($user->campus)->toBe('bracu')
        ->and($user->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('signs in an existing student, and counts Google as proof of their address', function () {
    $existing = User::factory()->unverified()->create(['email' => 'rafi@g.bracu.ac.bd', 'name' => 'Rafi']);
    googleSays('Rafi@G.BRACU.AC.BD');

    $this->get(route('auth.google.callback'));

    $this->assertAuthenticatedAs($existing);
    expect($existing->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(User::count())->toBe(1)
        ->and($existing->fresh()->name)->toBe('Rafi'); // their own name stays
});

it('locks out whoever signed up with the address before its owner proved it', function () {
    $squatted = User::factory()->unverified()->create(['email' => 'rafi@g.bracu.ac.bd', 'password' => 'squatter-password']);
    $own = User::factory()->create(['email' => 'mim@g.bracu.ac.bd', 'password' => 'my-own-password']);

    googleSays('rafi@g.bracu.ac.bd');
    $this->get(route('auth.google.callback'));
    googleSays('mim@g.bracu.ac.bd');
    $this->get(route('auth.google.callback'));

    expect(Hash::check('squatter-password', $squatted->fresh()->password))->toBeFalse()
        ->and(Hash::check('my-own-password', $own->fresh()->password))->toBeTrue(); // a verified account keeps its password
});

it('refuses a Google account that is not a university address, or that Google has not verified', function (string $email, bool $verified) {
    googleSays($email, $verified);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Sign in with your university Google account (like name@g.bracu.ac.bd).']);

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'personal Gmail' => ['someone@gmail.com', true],
    'unverified university address' => ['rafi@g.bracu.ac.bd', false],
]);

it('goes back to the login page if the student backs out at Google', function () {
    Socialite::shouldReceive('driver->redirectUrl->user')->andThrow(new InvalidStateException);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('shows the Google button only once Google sign-in is set up', function () {
    $this->get(route('login'))->assertSee('Continue with Google');

    config(['services.google.client_id' => null]);
    $this->get(route('login'))->assertDontSee('Continue with Google');
});
