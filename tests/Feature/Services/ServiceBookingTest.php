<?php

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\ServiceBookingStatus;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\ServiceBooking;
use App\Models\ServiceSlot;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

/* F13: one student per slot and date, a video room for the session, no cancelling within 2 hours. */

beforeEach(function () {
    // A fixed "now" so the weekdays in these tests never depend on the day they are run: a Monday, 9 AM.
    $this->monday = Carbon::parse('next monday 09:00');
    $this->travelTo($this->monday);
    $this->wednesday = $this->monday->copy()->addDays(2)->startOfDay();

    $this->tutor = User::factory()->create(['name' => 'Tanvir Tutor']);
    $this->student = User::factory()->create(['name' => 'Sadia Student']);
    $this->tutoring = Listing::factory()->service()->create(['user_id' => $this->tutor->id, 'title' => 'Calculus tutoring', 'price' => 500]);
    // Every Wednesday, 3 PM to 4 PM.
    $this->slot = ServiceSlot::factory()->create([
        'listing_id' => $this->tutoring->id, 'day_of_week' => 3, 'start_time' => '15:00', 'end_time' => '16:00',
    ]);
});

/** Post the booking form as the given student for the slot on the given day. */
function bookSession(User $user, ServiceSlot $slot, Carbon $day)
{
    return test()->actingAs($user)->post(route('service-bookings.store', $slot->listing_id), [
        'session' => $slot->id.':'.$day->toDateString(),
    ]);
}

/** Finish the fake gateway page the way the student would: 'success', 'fail' or 'cancel'. */
function paySession(ServiceBooking $booking, string $outcome = 'success')
{
    $tranId = $booking->payment->tran_id;

    return test()->post(route("payments.{$outcome}"), ['tran_id' => $tranId, 'val_id' => "FAKE-{$tranId}"]);
}

/** A booked and paid session for the test's student. */
function paidSession(): ServiceBooking
{
    bookSession(test()->student, test()->slot, test()->wednesday);
    $booking = ServiceBooking::sole();
    paySession($booking);

    return $booking->fresh();
}

it('lists the coming sessions of a weekly slot on the booking page', function () {
    $this->actingAs($this->student)->get(route('service-bookings.create', $this->tutoring))
        ->assertOk()
        ->assertSee($this->wednesday->format('l j M'))                    // this week
        ->assertSee($this->wednesday->copy()->addWeek()->format('l j M'))  // and next week: the slot repeats
        ->assertSee('3:00 PM – 4:00 PM');
});

it('holds the session, charges the listing price and sends the student to pay', function () {
    $response = bookSession($this->student, $this->slot, $this->wednesday);

    $booking = ServiceBooking::sole();
    $payment = Payment::sole();

    $response->assertRedirect(route('payments.fake', $payment->tran_id));
    expect($booking->student_id)->toBe($this->student->id)
        ->and($booking->session_date->toDateString())->toBe($this->wednesday->toDateString())
        ->and($booking->starts_at->format('Y-m-d H:i'))->toBe($this->wednesday->format('Y-m-d').' 15:00')
        ->and($booking->price)->toBe('500.00')
        ->and($booking->awaitsPayment())->toBeTrue()
        ->and($booking->meeting_url)->toBeNull()
        ->and($payment->purpose)->toBe(PaymentPurpose::Service)
        ->and($payment->amount)->toBe('500.00')
        ->and($payment->user_id)->toBe($this->student->id);
});

it('confirms the booking when the payment succeeds, opens a video room and tells both students', function () {
    bookSession($this->student, $this->slot, $this->wednesday);
    $booking = ServiceBooking::sole();

    paySession($booking)->assertRedirect(route('checkout.result', $booking->payment->tran_id));
    $this->actingAs($this->student)->get(route('checkout.result', $booking->payment->tran_id))
        ->assertRedirect(route('service-bookings.show', $booking));

    $booking->refresh();
    expect($booking->status)->toBe(ServiceBookingStatus::Booked)
        ->and($booking->isConfirmed())->toBeTrue()
        ->and($booking->meeting_url)->toStartWith(config('campustrade.service_video_url').'/CampusTrade-')
        ->and($this->student->notifications()->count())->toBe(1)
        ->and($this->tutor->notifications()->count())->toBe(1);
});

it('cancels the booking and frees the session when the payment fails or is cancelled', function (string $outcome) {
    bookSession($this->student, $this->slot, $this->wednesday);
    $booking = ServiceBooking::sole();

    paySession($booking, $outcome);

    expect($booking->fresh()->status)->toBe(ServiceBookingStatus::Cancelled);

    // The session is free again for someone else.
    bookSession(User::factory()->create(), $this->slot, $this->wednesday)->assertSessionHasNoErrors();
    expect(ServiceBooking::where('status', ServiceBookingStatus::Booked)->count())->toBe(1);
})->with(['fail', 'cancel']);

it('does not let a second student book a session that is already booked', function () {
    paidSession();
    $other = User::factory()->create();

    bookSession($other, $this->slot, $this->wednesday)->assertSessionHasErrors('session');

    expect(ServiceBooking::count())->toBe(1)
        ->and(Payment::count())->toBe(1);

    // The same slot one week later is a different session and is still free.
    bookSession($other, $this->slot, $this->wednesday->copy()->addWeek())->assertSessionHasNoErrors();
    expect(ServiceBooking::count())->toBe(2);
});

it('also holds the session while the first student is still paying', function () {
    bookSession($this->student, $this->slot, $this->wednesday); // not paid yet

    bookSession(User::factory()->create(), $this->slot, $this->wednesday)->assertSessionHasErrors('session');

    expect(ServiceBooking::count())->toBe(1);
});

it('is stopped by the database even if two bookings slip past the check', function () {
    ServiceBooking::factory()->create(['service_slot_id' => $this->slot->id, 'session_date' => $this->wednesday]);

    expect(fn () => ServiceBooking::factory()->create(['service_slot_id' => $this->slot->id, 'session_date' => $this->wednesday]))
        ->toThrow(QueryException::class, 'service_bookings_one_per_slot_date');
});

it('frees a session that was not paid within the hold', function () {
    bookSession($this->student, $this->slot, $this->wednesday);

    $this->travel((int) config('campustrade.checkout_hold_minutes') + 1)->minutes();
    $this->artisan('services:release-unpaid')->assertSuccessful();

    expect(ServiceBooking::sole()->status)->toBe(ServiceBookingStatus::Cancelled)
        ->and(Payment::sole()->status)->toBe(PaymentStatus::Expired);
});

it('refuses sessions that are not on the list', function (Closure $session) {
    $this->actingAs($this->student)->post(route('service-bookings.store', $this->tutoring), ['session' => $session($this)])
        ->assertSessionHasErrors('session');

    expect(ServiceBooking::count())->toBe(0);
})->with([
    'the wrong weekday' => [fn ($t) => $t->slot->id.':'.$t->wednesday->copy()->addDay()->toDateString()],
    'a day in the past' => [fn ($t) => $t->slot->id.':'.$t->wednesday->copy()->subWeek()->toDateString()],
    'too far ahead' => [fn ($t) => $t->slot->id.':'.$t->wednesday->copy()->addWeeks(8)->toDateString()],
    'a slot of another listing' => [fn ($t) => ServiceSlot::factory()->create(['day_of_week' => 3])->id.':'.$t->wednesday->toDateString()],
    'nonsense' => [fn () => 'tomorrow please'],
]);

it('refuses a session that has already started today', function () {
    $this->travelTo($this->wednesday->copy()->setTime(15, 30));

    bookSession($this->student, $this->slot, $this->wednesday)->assertSessionHasErrors('session');
});

it('does not let the provider book their own service or a slot they removed', function () {
    bookSession($this->tutor, $this->slot, $this->wednesday)->assertSessionHasErrors('session');
    $this->actingAs($this->tutor)->get(route('service-bookings.create', $this->tutoring))->assertForbidden();

    $this->slot->update(['is_active' => false]);
    bookSession($this->student, $this->slot, $this->wednesday)->assertSessionHasErrors('session');

    expect(ServiceBooking::count())->toBe(0);
});

it('books a free service straight away, without a payment', function () {
    $this->tutoring->update(['price' => 0]);

    $response = bookSession($this->student, $this->slot, $this->wednesday);

    $booking = ServiceBooking::sole();
    $response->assertRedirect(route('service-bookings.show', $booking));
    expect(Payment::count())->toBe(0)
        ->and($booking->meeting_url)->not->toBeNull()
        ->and($this->tutor->notifications()->count())->toBe(1);
});

it('lets the student cancel more than 2 hours before the session, which frees it', function () {
    $booking = paidSession();

    // 12:59 PM on the day: 2 hours and 1 minute before the 3 PM start.
    $this->travelTo($this->wednesday->copy()->setTime(12, 59));
    $this->actingAs($this->student)->post(route('service-bookings.cancel', $booking))
        ->assertRedirect(route('service-bookings.show', $booking));

    expect($booking->fresh()->status)->toBe(ServiceBookingStatus::Cancelled)
        ->and($booking->fresh()->cancelled_at)->not->toBeNull();
    expect($this->student->wallet()->value('balance'))->toBe('500.00'); // all of it back, in the wallet

    bookSession(User::factory()->create(), $this->slot, $this->wednesday)->assertSessionHasNoErrors();
});

it('does not allow cancelling within 2 hours of the session', function (string $who) {
    $booking = paidSession();

    // 1:00 PM: exactly 2 hours before the start, so the window has closed.
    $this->travelTo($this->wednesday->copy()->setTime(13, 0));
    $this->actingAs($this->{$who})->post(route('service-bookings.cancel', $booking))
        ->assertRedirect(route('service-bookings.show', $booking))
        ->assertSessionHas('status', "A session can't be cancelled within 2 hours of its start.");

    expect($booking->fresh()->status)->toBe(ServiceBookingStatus::Booked);
    expect($this->student->wallet()->exists())->toBeFalse();
})->with(['student', 'tutor']);

it('lets the provider cancel in time too, and tells the student', function () {
    $booking = paidSession();

    $this->actingAs($this->tutor)->post(route('service-bookings.cancel', $booking));

    expect($booking->fresh()->status)->toBe(ServiceBookingStatus::Cancelled)
        ->and($this->student->notifications()->pluck('data')->pluck('title'))->toContain('Session cancelled', 'Refund of Tk 500');
});

it('keeps a booking private to its two students', function () {
    $booking = paidSession();
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('service-bookings.show', $booking))->assertForbidden();
    $this->actingAs($stranger)->get(route('service-bookings.room', $booking))->assertForbidden();
    $this->actingAs($stranger)->post(route('service-bookings.cancel', $booking))->assertForbidden();

    $this->actingAs($this->student)->get(route('service-bookings.show', $booking))->assertOk()->assertSee('Calculus tutoring');
    $this->actingAs($this->tutor)->get(route('service-bookings.show', $booking))->assertOk()->assertSee('Sadia Student');

    expect($booking->fresh()->status)->toBe(ServiceBookingStatus::Booked);
});

it('hides an unpaid booking from the provider', function () {
    bookSession($this->student, $this->slot, $this->wednesday);
    $booking = ServiceBooking::sole();

    $this->actingAs($this->tutor)->get(route('service-bookings.show', $booking))->assertForbidden();
    $this->actingAs($this->tutor)->get(route('service-bookings.index', ['tab' => 'providing']))->assertOk()->assertDontSee('Calculus tutoring');
});

it('opens the video room 10 minutes before the session and closes it when the slot ends', function () {
    $booking = paidSession();
    $room = route('service-bookings.room', $booking);

    $this->travelTo($this->wednesday->copy()->setTime(14, 49));
    $this->actingAs($this->student)->get($room)->assertRedirect(route('service-bookings.show', $booking));

    $this->travelTo($this->wednesday->copy()->setTime(14, 50));
    $this->actingAs($this->student)->get($room)->assertOk()->assertSee($booking->meeting_url, false);
    $this->actingAs($this->tutor)->get($room)->assertOk();

    $this->travelTo($this->wednesday->copy()->setTime(16, 0));
    $this->actingAs($this->student)->get($room)->assertRedirect(route('service-bookings.show', $booking));
});

it('lets the provider close a session once it has started', function (string $outcome, ServiceBookingStatus $status) {
    $booking = paidSession();
    $finish = route('service-bookings.finish', $booking);

    // Not before the start, and never by the student.
    $this->actingAs($this->tutor)->post($finish, ['outcome' => $outcome]);
    expect($booking->fresh()->status)->toBe(ServiceBookingStatus::Booked);

    $this->travelTo($this->wednesday->copy()->setTime(16, 5));
    $this->actingAs($this->student)->post($finish, ['outcome' => $outcome]);
    expect($booking->fresh()->status)->toBe(ServiceBookingStatus::Booked);

    $this->actingAs($this->tutor)->post($finish, ['outcome' => $outcome])->assertRedirect(route('service-bookings.show', $booking));
    expect($booking->fresh()->status)->toBe($status);

    // The provider earns the price minus the 5% commission, once, also for a no-show.
    $this->actingAs($this->tutor)->post($finish, ['outcome' => $outcome]);
    expect($this->tutor->wallet()->value('balance'))->toBe('475.00')
        ->and($this->tutor->notifications()->where('data->title', 'You earned Tk 475')->count())->toBe(1);
})->with([
    ['completed', ServiceBookingStatus::Completed],
    ['no_show', ServiceBookingStatus::NoShow],
]);

it('shows paid sessions in the right list for each student', function () {
    paidSession();

    $this->actingAs($this->student)->get(route('service-bookings.index'))->assertOk()->assertSee('Calculus tutoring');
    $this->actingAs($this->student)->get(route('service-bookings.index', ['tab' => 'providing']))->assertOk()->assertDontSee('Calculus tutoring');
    $this->actingAs($this->tutor)->get(route('service-bookings.index', ['tab' => 'providing']))->assertOk()->assertSee('Calculus tutoring');
});

it('shows a Book a session button on a service listing, and Manage weekly slots to its owner', function () {
    $this->actingAs($this->student)->get(route('listings.show', $this->tutoring))
        ->assertOk()->assertSee(route('service-bookings.create', $this->tutoring));
    $this->actingAs($this->tutor)->get(route('listings.show', $this->tutoring))
        ->assertOk()->assertSee(route('service-slots.index', $this->tutoring));
});

it('never gives a provider two sessions at the same time, even in different services', function () {
    $physics = Listing::factory()->service()->create(['user_id' => $this->tutor->id, 'title' => 'Physics tutoring', 'price' => 500]);
    $overlapping = ServiceSlot::factory()->create(['listing_id' => $physics->id, 'day_of_week' => 3, 'start_time' => '15:30', 'end_time' => '16:30']);
    $after = ServiceSlot::factory()->create(['listing_id' => $physics->id, 'day_of_week' => 3, 'start_time' => '16:30', 'end_time' => '17:30']);
    paidSession(); // Wednesday, 3 to 4 PM
    $rival = User::factory()->create();

    bookSession($rival, $overlapping, $this->wednesday)->assertSessionHasErrors('session');
    bookSession($rival, $overlapping, $this->wednesday->copy()->addWeek())->assertSessionHasNoErrors();
    bookSession($rival, $after, $this->wednesday)->assertSessionHasNoErrors();
});

it('lets the student review the provider once, after the session took place', function () {
    $booking = paidSession();
    $review = fn () => $this->actingAs($this->student)->post(route('service-bookings.review', $booking), ['rating' => 5, 'comment' => 'Clear and patient']);

    $review()->assertSessionHasErrors('rating');
    $booking->forceFill(['status' => ServiceBookingStatus::Completed])->save();
    $this->actingAs($this->student)->get(route('service-bookings.show', $booking))->assertSee('Rate Tanvir');
    $review()->assertSessionHasNoErrors();
    $review()->assertSessionHasErrors('rating');

    expect($this->tutor->fresh()->reviews_count)->toBe(1);
    $this->actingAs($this->tutor)->get(route('service-bookings.show', $booking))->assertSee('Clear and patient');
    $this->actingAs($this->tutor)->post(route('service-bookings.review', $booking), ['rating' => 5])->assertSessionHasErrors('rating');
});
