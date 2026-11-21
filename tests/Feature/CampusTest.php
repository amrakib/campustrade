<?php

use App\Models\User;

/* A student's campus is worked out from their university email and stored on the user. */

it('maps an email domain to its campus code', function (string $email, ?string $campus) {
    expect(User::campusForEmail($email))->toBe($campus);
})->with([
    'exact domain' => ['rafi@g.bracu.ac.bd', 'bracu'],
    'second domain of one university' => ['rafi@s.diu.edu.bd', 'diu'],
    'first domain of the same university' => ['rafi@diu.edu.bd', 'diu'],
    'subdomain where allowed' => ['rafi@bscse.uiu.ac.bd', 'uiu'],
    'base of a subdomain rule' => ['rafi@du.ac.bd', 'du'],
    'uppercase' => ['Rafi@NorthSouth.edu', 'nsu'],
    'not a university' => ['rafi@gmail.com', null],
    'subdomain where not allowed' => ['rafi@x.northsouth.edu', null],
    'lookalike domain' => ['rafi@evilnorthsouth.edu', null],
]);

it('sets the campus when a student signs up', function () {
    $this->post('/register', [
        'name' => 'Rafi', 'email' => 'rafi@northsouth.edu',
        'password' => 'password', 'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'rafi@northsouth.edu')->first()->campus)->toBe('nsu');
});

it('updates the campus when the email changes to another university', function () {
    $user = User::factory()->create(['email' => 'rafi@g.bracu.ac.bd']);
    expect($user->campus)->toBe('bracu');

    $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'rafi@iub.edu.bd']);

    expect($user->fresh()->campus)->toBe('iub');
});

it('cannot be set by hand to a campus that does not match the email', function () {
    $user = User::factory()->create(['email' => 'rafi@g.bracu.ac.bd']);

    $user->forceFill(['campus' => 'nsu'])->save();

    expect($user->fresh()->campus)->toBe('bracu');
});
