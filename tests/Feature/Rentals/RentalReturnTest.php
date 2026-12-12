<?php

use App\Enums\RentalStatus;
use App\Events\RentalSettled;
use App\Models\Listing;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Support\Facades\Event;

/*
 * F12: the owner hands the item over, then checks it back in. Late fee = daily rate x days late;
 * late and damage fees come out of the deposit and the rest is refunded.
 */

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Tanvir Owner']);
    $this->renter = User::factory()->create(['name' => 'Sadia Renter']);
    $this->camera = Listing::factory()->forRent()->create([
        'user_id' => $this->owner->id, 'title' => 'DSLR camera', 'daily_rate' => 200, 'deposit_amount' => 1000,
    ]);
});

/** A paid rental of the camera whose last day is $endsInDays from today (negative = already overdue). */
function cameraRental(int $endsInDays = 2, string $status = 'active'): Rental
{
    $end = today()->addDays($endsInDays);

    return Rental::factory()->between($end->copy()->subDays(2)->toDateString(), $end->toDateString())->create([
        'listing_id' => test()->camera->id,
        'renter_id' => test()->renter->id,
        'status' => $status,
        'picked_up_at' => $status === 'active' ? $end->copy()->subDays(2)->setTime(10, 0) : null,
    ]);
}

function settleAs(User $user, Rental $rental, array $input = [])
{
    return test()->actingAs($user)->post(route('rentals.return', $rental), ['returned_on' => today()->toDateString(), ...$input]);
}

it('lets the owner mark the item picked up from the first day', function () {
    $rental = cameraRental(2, 'confirmed'); // started today

    $this->actingAs($this->owner)->post(route('rentals.pick-up', $rental))->assertRedirect(route('rentals.show', $rental));

    expect($rental->fresh()->status)->toBe(RentalStatus::Active)
        ->and($rental->fresh()->picked_up_at)->not->toBeNull()
        ->and($this->renter->notifications()->count())->toBe(1);
});

it('does not allow pick-up before the first day, by the renter, or by a stranger', function () {
    $early = cameraRental(5, 'confirmed'); // starts in 3 days
    $this->actingAs($this->owner)->post(route('rentals.pick-up', $early));
    expect($early->fresh()->status)->toBe(RentalStatus::Confirmed);

    $today = Rental::factory()->between(today()->subDays(20)->toDateString(), today()->subDays(19)->toDateString())
        ->create(['listing_id' => $this->camera->id, 'renter_id' => $this->renter->id]);
    $this->actingAs($this->renter)->post(route('rentals.pick-up', $today));
    $this->actingAs(User::factory()->create())->post(route('rentals.pick-up', $today))->assertForbidden();
    expect($today->fresh()->status)->toBe(RentalStatus::Confirmed);
});

it('refunds the whole deposit when the item is back on time and undamaged', function () {
    Event::fake([RentalSettled::class]);
    $rental = cameraRental(0); // last day is today

    settleAs($this->owner, $rental)->assertRedirect(route('rentals.show', $rental))->assertSessionHasNoErrors();

    $rental->refresh();
    expect($rental->status)->toBe(RentalStatus::Returned)
        ->and($rental->late_days)->toBe(0)
        ->and($rental->late_fee)->toBe('0.00')
        ->and($rental->damage_fee)->toBe('0.00')
        ->and($rental->deposit_refund)->toBe('1000.00')
        ->and($rental->returned_at)->not->toBeNull()
        ->and($rental->settled_at)->not->toBeNull();
    Event::assertDispatched(RentalSettled::class, fn (RentalSettled $e) => $e->rental->is($rental));
});

it('charges the daily rate for each day late and refunds the rest of the deposit', function () {
    $rental = cameraRental(-3); // due 3 days ago

    settleAs($this->owner, $rental);

    $rental->refresh();
    expect($rental->late_days)->toBe(3)
        ->and($rental->late_fee)->toBe('600.00')        // 200 x 3
        ->and($rental->deposit_refund)->toBe('400.00'); // 1000 - 600
});

it('uses the return date the owner enters, not the day the form is filled in', function () {
    $rental = cameraRental(-3);

    settleAs($this->owner, $rental, ['returned_on' => today()->subDays(2)->toDateString()]); // came back 1 day late

    expect($rental->fresh()->late_days)->toBe(1)
        ->and($rental->fresh()->late_fee)->toBe('200.00')
        ->and($rental->fresh()->deposit_refund)->toBe('800.00');
});

it('takes a damage fee out of the deposit together with the late fee', function () {
    $rental = cameraRental(-1); // 1 day late

    settleAs($this->owner, $rental, ['damage_fee' => '350.50', 'damage_notes' => 'Cracked lens cap']);

    $rental->refresh();
    expect($rental->late_fee)->toBe('200.00')
        ->and($rental->damage_fee)->toBe('350.50')
        ->and($rental->damage_notes)->toBe('Cracked lens cap')
        ->and($rental->deposit_refund)->toBe('449.50'); // 1000 - 200 - 350.50
});

it('never refunds less than zero when the fees are more than the deposit', function () {
    $rental = cameraRental(-4); // 4 days late = 800

    settleAs($this->owner, $rental, ['damage_fee' => '500', 'damage_notes' => 'Broken screen']);

    $rental->refresh();
    expect($rental->late_fee)->toBe('800.00')
        ->and($rental->damage_fee)->toBe('500.00')
        ->and($rental->deposit_refund)->toBe('0.00')
        ->and($rental->settlementFor($rental->returned_at, 50000)['owed'])->toBe(30000); // Tk 300 still owed

    $this->actingAs($this->renter)->get(route('rentals.show', $rental))->assertOk()->assertSee('You still owe the owner');
});

it('works out the settlement in the model', function () {
    $rental = cameraRental(0);

    expect($rental->settlementFor(today()))->toMatchArray(['late_days' => 0, 'late_fee' => 0, 'refund' => 100000])
        ->and($rental->settlementFor(today()->subDay()))->toMatchArray(['late_days' => 0, 'refund' => 100000]) // early is not late
        ->and($rental->settlementFor(today()->addDays(2), 10000))
        ->toBe(['late_days' => 2, 'late_fee' => 40000, 'damage_fee' => 10000, 'deducted' => 50000, 'refund' => 50000, 'owed' => 0]);
});

it('validates the return form', function () {
    $rental = cameraRental(0);

    settleAs($this->owner, $rental, ['returned_on' => today()->addDay()->toDateString()])->assertSessionHasErrors('returned_on');
    settleAs($this->owner, $rental, ['returned_on' => today()->subDays(10)->toDateString()])->assertSessionHasErrors('returned_on'); // before pick-up
    settleAs($this->owner, $rental, ['damage_fee' => '-5'])->assertSessionHasErrors('damage_fee');
    settleAs($this->owner, $rental, ['damage_fee' => '10.555', 'damage_notes' => 'x'])->assertSessionHasErrors('damage_fee');
    settleAs($this->owner, $rental, ['damage_fee' => '100'])->assertSessionHasErrors('damage_notes');

    expect($rental->fresh()->status)->toBe(RentalStatus::Active);
});

it('lets only the owner settle, only while the item is out, and only once', function () {
    $rental = cameraRental(-1);

    settleAs($this->renter, $rental);
    settleAs(User::factory()->create(), $rental)->assertForbidden();
    expect($rental->fresh()->status)->toBe(RentalStatus::Active);

    settleAs($this->owner, $rental);
    settleAs($this->owner, $rental, ['damage_fee' => '900', 'damage_notes' => 'Second try']); // ignored
    expect($rental->fresh()->deposit_refund)->toBe('800.00')->and($rental->fresh()->damage_fee)->toBe('0.00');

    $booked = Rental::factory()->between(today()->addDays(30)->toDateString(), today()->addDays(31)->toDateString())
        ->create(['listing_id' => $this->camera->id, 'renter_id' => $this->renter->id]);
    settleAs($this->owner, $booked);
    expect($booked->fresh()->status)->toBe(RentalStatus::Confirmed);
});

it('tells the renter how the deposit was settled', function () {
    settleAs($this->owner, cameraRental(-1));

    $alert = $this->renter->notifications()->sole();
    expect($alert->data['title'])->toBe('Deposit settled')
        ->and($alert->data['body'])->toContain('Tk 200')->toContain('Tk 800');
});

it('shows the return form to the owner and the settlement to both students', function () {
    $rental = cameraRental(-2);

    $this->actingAs($this->owner)->get(route('rentals.show', $rental))
        ->assertOk()->assertSee('Check the item back in')->assertSee('2 days late');
    $this->actingAs($this->renter)->get(route('rentals.show', $rental))
        ->assertOk()->assertDontSee('Check the item back in')->assertSee('2 days late');

    settleAs($this->owner, $rental);

    $this->actingAs($this->renter)->get(route('rentals.show', $rental))
        ->assertOk()->assertSee('Deposit settlement')->assertSee('Refunded to you')->assertSee('Tk 600');
    $this->actingAs($this->owner)->get(route('rentals.show', $rental))
        ->assertOk()->assertSee('Refunded to renter')->assertDontSee('Check the item back in');
});
