<?php

use App\Models\Listing;
use App\Models\ServiceBooking;
use App\Models\ServiceSlot;
use App\Models\User;

/* F13: a provider publishes recurring weekly slots on a service listing. */

beforeEach(function () {
    $this->tutor = User::factory()->create(['name' => 'Tanvir Tutor']);
    $this->tutoring = Listing::factory()->service()->create(['user_id' => $this->tutor->id, 'price' => 500]);
});

/** Post the "add a slot" form as the given student. */
function addSlot(User $user, Listing $listing, int $day, string $start, string $end)
{
    return test()->actingAs($user)->post(route('service-slots.store', $listing), [
        'day_of_week' => $day, 'start_time' => $start, 'end_time' => $end,
    ]);
}

it('lets the provider publish a weekly slot', function () {
    addSlot($this->tutor, $this->tutoring, 3, '15:00', '16:00')
        ->assertRedirect(route('service-slots.index', $this->tutoring));

    $slot = ServiceSlot::sole();
    expect($slot->listing_id)->toBe($this->tutoring->id)
        ->and($slot->day_of_week)->toBe(3)
        ->and($slot->dayName())->toBe('Wednesday')
        ->and($slot->timeRange())->toBe('3:00 PM – 4:00 PM')
        ->and($slot->is_active)->toBeTrue();

    $this->actingAs($this->tutor)->get(route('service-slots.index', $this->tutoring))
        ->assertOk()->assertSee('Wednesday')->assertSee('3:00 PM – 4:00 PM');
});

it('refuses a slot that ends before it starts', function () {
    addSlot($this->tutor, $this->tutoring, 3, '16:00', '15:00')->assertSessionHasErrors('end_time');

    expect(ServiceSlot::count())->toBe(0);
});

it('refuses a slot that overlaps another slot on the same day, but allows the same time on another day', function () {
    addSlot($this->tutor, $this->tutoring, 3, '15:00', '16:00');

    addSlot($this->tutor, $this->tutoring, 3, '15:30', '16:30')->assertSessionHasErrors('start_time');
    addSlot($this->tutor, $this->tutoring, 3, '16:00', '17:00')->assertSessionHasNoErrors(); // back to back is fine
    addSlot($this->tutor, $this->tutoring, 4, '15:00', '16:00')->assertSessionHasNoErrors();

    expect(ServiceSlot::count())->toBe(3);
});

it('only lets the owner of a service listing manage its slots', function () {
    $stranger = User::factory()->create();
    $camera = Listing::factory()->forRent()->create(['user_id' => $this->tutor->id]);

    addSlot($stranger, $this->tutoring, 3, '15:00', '16:00')->assertForbidden();
    $this->actingAs($stranger)->get(route('service-slots.index', $this->tutoring))->assertForbidden();
    addSlot($this->tutor, $camera, 3, '15:00', '16:00')->assertForbidden(); // not a service

    $slot = ServiceSlot::factory()->create(['listing_id' => $this->tutoring->id]);
    $this->actingAs($stranger)->delete(route('service-slots.destroy', $slot))->assertForbidden();

    expect(ServiceSlot::count())->toBe(1);
});

it('deletes a slot nobody booked, and only switches off a slot that has bookings', function () {
    $free = ServiceSlot::factory()->create(['listing_id' => $this->tutoring->id, 'day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '11:00']);
    $used = ServiceSlot::factory()->create(['listing_id' => $this->tutoring->id, 'day_of_week' => 2, 'start_time' => '10:00', 'end_time' => '11:00']);
    ServiceBooking::factory()->create(['service_slot_id' => $used->id]);

    $this->actingAs($this->tutor)->delete(route('service-slots.destroy', $free))->assertRedirect();
    $this->actingAs($this->tutor)->delete(route('service-slots.destroy', $used))->assertRedirect();

    expect(ServiceSlot::find($free->id))->toBeNull()
        ->and($used->fresh()->is_active)->toBeFalse()
        ->and(ServiceBooking::count())->toBe(1);

    // Adding the same slot again switches the old one back on instead of making a duplicate.
    addSlot($this->tutor, $this->tutoring, 2, '10:00', '11:00')->assertSessionHasNoErrors();
    expect(ServiceSlot::count())->toBe(1)->and($used->fresh()->is_active)->toBeTrue();
});
