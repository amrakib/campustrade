<?php

use App\Models\Payment;
use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@g.bracu.ac.bd',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@g.bracu.ac.bd', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('email cannot be changed to a non-university address', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile', ['name' => $user->name, 'email' => 'me@gmail.com'])
        ->assertSessionHasErrors('email');

    expect($user->fresh()->email)->not->toBe('me@gmail.com');
});

test('an account with payments is kept and the student is told why', function () {
    $user = User::factory()->create();
    Payment::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')
        ->assertSessionHasErrorsIn('userDeletion', ['password' => "This account has payments or orders, so it can't be deleted."]);

    $this->assertAuthenticated();
    expect($user->fresh())->not->toBeNull();
});

test('a suspended student cannot delete the account to start over', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $this->actingAs($user)->from('/profile')->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');

    expect($user->fresh())->not->toBeNull();
});
