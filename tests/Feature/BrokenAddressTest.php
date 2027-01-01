<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

// A mistyped or made-up address gets a "not found" or an error message, never a crash.

const TOO_LONG = '99999999999999999999999'; // longer than any id the database can hold

it('answers 404 to an id no record can have', function (string $method, string $path) {
    $this->actingAs(User::factory()->create())->call($method, $path)->assertNotFound();
})->with([
    ['GET', '/listings/'.TOO_LONG],
    ['GET', '/sellers/'.TOO_LONG],
    ['GET', '/rentals/'.TOO_LONG],
    ['GET', '/service-bookings/'.TOO_LONG],
    ['GET', '/messages/'.TOO_LONG],
    ['DELETE', '/cart/'.TOO_LONG],
    ['DELETE', '/cart/abc'],
    ['POST', '/offers/'.TOO_LONG.'/accept'],
]);

it('refuses text the database cannot store', function (string $query) {
    $this->get('/?q='.$query)->assertBadRequest();
})->with(['broken character' => '%FF%FE', 'null byte' => 'a%00b']);

it('checks the address even when the form has a field with the same name', function () {
    $this->post('/login?email=%FF', ['email' => 'rafi@g.bracu.ac.bd', 'password' => 'password'])->assertBadRequest();
});

it('opens the reset page when the email in the link is broken', function () {
    $this->get('/reset-password/token?email[]=x')->assertOk();
});

it('explains an expired form and too many tries on a page of the site', function (int $status, string $title) {
    Route::middleware('web')->get('/_error-test', fn () => abort($status));

    $this->get('/_error-test')->assertStatus($status)->assertSee($title)->assertSee('Back to the board');
})->with([[419, 'This page expired'], [429, 'Too many tries']]);
