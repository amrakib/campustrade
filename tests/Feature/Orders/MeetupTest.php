<?php

use App\Enums\MeetupStatus;
use App\Models\User;

/* F10: the buyer and seller of a confirmed order agree a place and time to meet. */

beforeEach(function () {
    $this->buyer = User::factory()->create();
    $this->seller = User::factory()->create();
    $this->order = orderBetween($this->buyer, $this->seller, 'confirmed');
    $this->when = now()->addDays(2)->setTime(16, 0);
});

function propose($test, User $who, array $data)
{
    return $test->actingAs($who)->from(route('orders.show', $test->order))->put(route('orders.meetup.propose', $test->order), $data);
}

it('lets either party propose a place and time', function () {
    propose($this, $this->buyer, ['location' => 'Library entrance', 'scheduled_at' => $this->when->format('Y-m-d\TH:i')])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect($this->order->fresh()->meetup)
        ->location->toBe('Library entrance')
        ->status->toBe(MeetupStatus::Proposed)
        ->proposed_by->toBe($this->buyer->id)
        ->and($this->order->fresh()->meetup->scheduled_at->equalTo($this->when))->toBeTrue();
});

it('lets the other party agree, but not the one who proposed', function () {
    propose($this, $this->buyer, ['location' => 'Library entrance', 'scheduled_at' => $this->when->format('Y-m-d\TH:i')]);

    $this->actingAs($this->buyer)->post(route('orders.meetup.agree', $this->order))->assertRedirect();
    expect($this->order->fresh()->meetup->status)->toBe(MeetupStatus::Proposed);

    $this->actingAs($this->seller)->post(route('orders.meetup.agree', $this->order))->assertRedirect();
    expect($this->order->fresh()->meetup)->status->toBe(MeetupStatus::Agreed)->agreed_at->not->toBeNull();
});

it('replaces the plan when someone proposes something else', function () {
    propose($this, $this->buyer, ['location' => 'Library entrance', 'scheduled_at' => $this->when->format('Y-m-d\TH:i')]);
    $this->actingAs($this->seller)->post(route('orders.meetup.agree', $this->order));

    propose($this, $this->seller, ['location' => 'Cafeteria', 'scheduled_at' => $this->when->copy()->addHour()->format('Y-m-d\TH:i')]);

    expect($this->order->fresh()->meetup)
        ->location->toBe('Cafeteria')->status->toBe(MeetupStatus::Proposed)->proposed_by->toBe($this->seller->id)->agreed_at->toBeNull();
});

it('only takes meetups on confirmed orders, from the two parties', function (string $case) {
    $order = $case === 'placed' ? orderBetween($this->buyer, $this->seller, 'placed') : $this->order;
    $who = $case === 'stranger' ? User::factory()->create() : $this->buyer;

    $this->actingAs($who)->put(route('orders.meetup.propose', $order), ['location' => 'Library', 'scheduled_at' => $this->when->format('Y-m-d\TH:i')]);

    expect($order->fresh()->meetup)->toBeNull();
})->with(['placed', 'stranger']);

it('checks the time and place', function (array $data, string $field) {
    propose($this, $this->buyer, $data)->assertSessionHasErrors($field);
})->with([
    'in the past' => [fn () => ['location' => 'Library', 'scheduled_at' => now()->subHour()->format('Y-m-d\TH:i')], 'scheduled_at'],
    'too far ahead' => [fn () => ['location' => 'Library', 'scheduled_at' => now()->addDays(15)->format('Y-m-d\TH:i')], 'scheduled_at'],
    'no place' => [fn () => ['location' => '  ', 'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i')], 'location'],
]);

it('shows the meetup and its actions on the order page', function () {
    propose($this, $this->buyer, ['location' => 'Library entrance', 'scheduled_at' => $this->when->format('Y-m-d\TH:i')]);

    $this->actingAs($this->seller)->get(route('orders.show', $this->order))
        ->assertOk()->assertSee('Library entrance')->assertSee('action="'.route('orders.meetup.agree', $this->order).'"', false);
});

it('ties meetup errors to their fields for screen readers', function () {
    propose($this, $this->buyer, ['location' => '', 'scheduled_at' => '']);

    $this->actingAs($this->buyer)->get(route('orders.show', $this->order))
        ->assertSee('aria-describedby="meetup-location-error"', false)
        ->assertSee('id="meetup-location-error"', false)
        ->assertSee('aria-describedby="meetup-time-error"', false);
});
