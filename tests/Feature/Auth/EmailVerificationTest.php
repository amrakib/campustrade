<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('signing up emails a verification link to the university address', function () {
    Notification::fake();

    $this->post('/register', ['name' => 'New Student', 'email' => 'new.student@g.bracu.ac.bd', 'password' => 'password', 'password_confirmation' => 'password']);

    Notification::assertSentTo(User::where('email', 'new.student@g.bracu.ac.bd')->sole(), VerifyEmail::class);
});

test('an unverified student is sent to verify their email before trading', function (string $method, string $uri) {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->unverified()->create())
        ->call($method, str_replace('{listing}', (string) $listing->id, $uri))
        ->assertRedirect(route('verification.notice'));
})->with([
    ['GET', '/cart'],
    ['POST', '/cart'],
    ['GET', '/listings/create'],
    ['GET', '/orders'],
    ['GET', '/offers'],
    ['POST', '/listings/{listing}/offers'],
    ['POST', '/listings/{listing}/questions'],
    ['GET', '/wanted'],
]);

test('an unverified student can still open their profile, to fix a mistyped address', function () {
    $this->actingAs(User::factory()->unverified()->create())->get('/profile')->assertOk();
});

test('a student can ask for a new verification link', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->from('/verify-email')->followingRedirects()->post('/email/verification-notification')
        ->assertOk()->assertSee('We sent a new verification link to your email.');

    Notification::assertSentTo($user, VerifyEmail::class);
});
