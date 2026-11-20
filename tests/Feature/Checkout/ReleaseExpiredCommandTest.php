<?php

use App\Enums\PaymentStatus;
use App\Models\Listing;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Console\Scheduling\Schedule;

/* F7: the scheduled job that frees abandoned checkout holds. */

it('the command releases expired holds', function () {
    $buyer = User::factory()->create();
    $listing = Listing::factory()->create(['price' => 500]);
    app(CartService::class)->add($buyer, $listing);
    $payment = app(CheckoutService::class)->start($buyer, [$listing->id], 50000);

    $this->travel(16)->minutes();

    $this->artisan('checkout:release-expired')
        ->expectsOutput('Released 1 expired checkout(s).')
        ->assertSuccessful();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Expired);
});

it('the command is scheduled every minute', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command, 'checkout:release-expired'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
