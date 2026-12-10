<?php

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;

/* F11: book a rental for a date range, pay daily rate x days plus the deposit, never double-book. */

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Tanvir Owner']);
    $this->renter = User::factory()->create(['name' => 'Sadia Renter']);
    $this->camera = Listing::factory()->forRent()->create([
        'user_id' => $this->owner->id, 'title' => 'DSLR camera', 'daily_rate' => 200, 'deposit_amount' => 1000,
    ]);
});

/** Post the booking form as the given student. */
function bookAs(User $user, Listing $listing, int $fromDay, int $toDay)
{
    return test()->actingAs($user)->post(route('rentals.store', $listing), [
        'start_date' => today()->addDays($fromDay)->toDateString(),
        'end_date' => today()->addDays($toDay)->toDateString(),
    ]);
}

/** Finish the fake gateway page the way the student would: 'success', 'fail' or 'cancel'. */
function payRental(Rental $rental, string $outcome = 'success')
{
    $tranId = $rental->payment->tran_id;

    return test()->post(route("payments.{$outcome}"), ['tran_id' => $tranId, 'val_id' => "FAKE-{$tranId}"]);
}

it('charges daily rate times inclusive days plus the deposit and sends the renter to pay', function () {
    $response = bookAs($this->renter, $this->camera, 1, 3); // 3 days

    $rental = Rental::sole();
    $payment = Payment::sole();

    $response->assertRedirect(route('payments.fake', $payment->tran_id));
    expect($rental->status)->toBe(RentalStatus::PendingPayment)
        ->and($rental->renter_id)->toBe($this->renter->id)
        ->and($rental->days())->toBe(3)
        ->and($rental->daily_rate)->toBe('200.00')
        ->and($rental->rental_amount)->toBe('600.00')   // 200 x 3
        ->and($rental->deposit_amount)->toBe('1000.00')
        ->and($payment->purpose)->toBe(PaymentPurpose::Rental)
        ->and($payment->amount)->toBe('1600.00')        // 600 + 1000
        ->and($payment->user_id)->toBe($this->renter->id);
});

it('confirms the rental when the payment succeeds and tells both students', function () {
    bookAs($this->renter, $this->camera, 1, 3);
    $rental = Rental::sole();

    payRental($rental)->assertRedirect(route('checkout.result', $rental->payment->tran_id));
    $this->actingAs($this->renter)->get(route('checkout.result', $rental->payment->tran_id))
        ->assertRedirect(route('rentals.show', $rental));

    expect($rental->fresh()->status)->toBe(RentalStatus::Confirmed)
        ->and($rental->payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($this->renter->notifications()->count())->toBe(1)
        ->and($this->owner->notifications()->count())->toBe(1);
});

it('cancels the rental and frees the dates when the payment fails or is cancelled', function (string $outcome) {
    bookAs($this->renter, $this->camera, 1, 3);
    payRental(Rental::sole(), $outcome);

    expect(Rental::sole()->status)->toBe(RentalStatus::Cancelled);

    bookAs(User::factory()->create(), $this->camera, 1, 3)->assertSessionHasNoErrors();
    expect(Rental::where('status', RentalStatus::PendingPayment)->count())->toBe(1);
})->with(['fail', 'cancel']);

it('rejects a booking that overlaps an existing one', function (int $from, int $to) {
    Rental::factory()->between(today()->addDays(5)->toDateString(), today()->addDays(7)->toDateString())
        ->create(['listing_id' => $this->camera->id]);

    bookAs($this->renter, $this->camera, $from, $to)->assertSessionHasErrors('start_date');

    expect(Rental::count())->toBe(1)->and(Payment::where('user_id', $this->renter->id)->count())->toBe(0);
})->with([
    'same dates' => [5, 7],
    'inside' => [6, 6],
    'around' => [4, 8],
    'touches the first day' => [3, 5],
    'touches the last day' => [7, 9],
]);

it('allows dates right before and right after an existing booking, and dates a cancelled booking held', function () {
    Rental::factory()->between(today()->addDays(5)->toDateString(), today()->addDays(7)->toDateString())
        ->create(['listing_id' => $this->camera->id]);
    Rental::factory()->cancelled()->between(today()->addDays(10)->toDateString(), today()->addDays(12)->toDateString())
        ->create(['listing_id' => $this->camera->id]);

    bookAs($this->renter, $this->camera, 3, 4)->assertSessionHasNoErrors();
    bookAs(User::factory()->create(), $this->camera, 8, 9)->assertSessionHasNoErrors();
    bookAs(User::factory()->create(), $this->camera, 10, 12)->assertSessionHasNoErrors();

    expect(Rental::where('status', RentalStatus::PendingPayment)->count())->toBe(3);
});

it('holds unpaid dates against other students, but replaces the same student\'s unfinished try', function () {
    bookAs($this->renter, $this->camera, 1, 3);
    bookAs(User::factory()->create(), $this->camera, 2, 4)->assertSessionHasErrors('start_date');

    bookAs($this->renter, $this->camera, 2, 4)->assertSessionHasNoErrors(); // changed their mind

    expect(Rental::where('status', RentalStatus::Cancelled)->count())->toBe(1)
        ->and(Rental::where('status', RentalStatus::PendingPayment)->count())->toBe(1);
});

it('releases unpaid bookings once the hold runs out', function () {
    bookAs($this->renter, $this->camera, 1, 3);

    $this->travel(config('campustrade.checkout_hold_minutes') + 1)->minutes();
    $this->artisan('rentals:release-unpaid')->assertSuccessful();

    expect(Rental::sole()->status)->toBe(RentalStatus::Cancelled)
        ->and(Payment::sole()->status)->toBe(PaymentStatus::Expired);
});

it('refuses the owner, a suspended student, and a listing that is not for rent', function () {
    bookAs($this->owner, $this->camera, 1, 2)->assertSessionHasErrors('listing');

    $suspended = User::factory()->create();
    $suspended->forceFill(['suspended_at' => now()])->save();
    bookAs($suspended, $this->camera, 1, 2)->assertSessionHasErrors('listing');

    bookAs($this->renter, Listing::factory()->create(), 1, 2)->assertSessionHasErrors('listing');
    bookAs($this->renter, Listing::factory()->forRent()->create(['status' => 'withdrawn']), 1, 2)->assertSessionHasErrors('listing');

    expect(Rental::count())->toBe(0);
});

it('validates the dates', function () {
    $this->actingAs($this->renter)->post(route('rentals.store', $this->camera), [
        'start_date' => today()->subDay()->toDateString(), 'end_date' => today()->addDay()->toDateString(),
    ])->assertSessionHasErrors('start_date');

    bookAs($this->renter, $this->camera, 3, 2)->assertSessionHasErrors('end_date');
    bookAs($this->renter, $this->camera, 1, 1 + config('campustrade.rental_max_days'))->assertSessionHasErrors('end_date');
    $this->actingAs($this->renter)->post(route('rentals.store', $this->camera), [])->assertSessionHasErrors(['start_date', 'end_date']);
});

it('shows the booking form with taken dates, and sends guests to log in', function () {
    Rental::factory()->between(today()->addDays(5)->toDateString(), today()->addDays(7)->toDateString())
        ->create(['listing_id' => $this->camera->id]);

    $this->get(route('rentals.create', $this->camera))->assertRedirect(route('login'));
    $this->actingAs($this->renter)->get(route('rentals.create', $this->camera))
        ->assertOk()->assertSee('Already booked')->assertSee(today()->addDays(5)->format('j M'));
    $this->actingAs($this->renter)->get(route('rentals.create', Listing::factory()->create()))->assertNotFound();
    $this->actingAs($this->owner)->get(route('rentals.create', $this->camera))->assertForbidden();
});

it('links the listing page to the booking form', function () {
    $this->actingAs($this->renter)->get(route('listings.show', $this->camera))
        ->assertOk()->assertSee(route('rentals.create', $this->camera), false)->assertDontSee('coming soon');
});

it('lists paid rentals for the renter and the owner, and keeps them private', function () {
    $paid = Rental::factory()->create(['listing_id' => $this->camera->id, 'renter_id' => $this->renter->id]);
    bookAs($this->renter, Listing::factory()->forRent()->create(['title' => 'Unpaid tent']), 1, 2);
    $unpaid = Rental::where('status', RentalStatus::PendingPayment)->sole();

    $this->actingAs($this->renter)->get(route('rentals.index'))->assertOk()->assertSee('DSLR camera')->assertDontSee('Unpaid tent');
    $this->actingAs($this->owner)->get(route('rentals.index'))->assertOk()->assertDontSee('DSLR camera');
    $this->actingAs($this->owner)->get(route('rentals.index', ['tab' => 'lending']))->assertOk()->assertSee('DSLR camera')->assertSee('Sadia Renter');

    $this->actingAs($this->renter)->get(route('rentals.show', $paid))->assertOk()->assertSee('Tk 1,600');
    $this->actingAs($this->owner)->get(route('rentals.show', $paid))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('rentals.show', $paid))->assertForbidden();
    $this->actingAs($this->renter)->get(route('rentals.show', $unpaid))->assertOk()->assertSee('Waiting for payment');
});
