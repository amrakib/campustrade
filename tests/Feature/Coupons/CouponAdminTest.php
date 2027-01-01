<?php

use App\Models\Coupon;
use App\Models\User;

/* F15: only administrators manage coupons; every field is validated with a clear message. */

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->student = User::factory()->create();
});

function couponForm(array $overrides = []): array
{
    return $overrides + [
        'code' => 'welcome20', 'discount_type' => 'percent', 'discount_value' => 20, 'max_discount' => 200,
        'min_order_amount' => 500, 'starts_at' => now()->subHour()->format('Y-m-d\TH:i'),
        'ends_at' => now()->addMonth()->format('Y-m-d\TH:i'), 'usage_limit' => 100, 'is_active' => 1,
    ];
}

function existingCoupon(array $overrides = []): Coupon
{
    return Coupon::factory()->create($overrides + [
        'code' => 'OLD10', 'discount_type' => 'percent', 'discount_value' => 10, 'max_discount' => null,
        'min_order_amount' => 0, 'starts_at' => now()->subDay(), 'ends_at' => now()->addWeek(),
        'usage_limit' => null, 'is_active' => true, 'created_by' => test()->admin->id,
    ]);
}

it('keeps coupons away from guests and students', function () {
    $coupon = existingCoupon();

    $this->get(route('admin.coupons.index'))->assertRedirect(route('login'));
    $this->actingAs($this->student)->get(route('admin.coupons.index'))->assertForbidden();
    $this->actingAs($this->student)->get(route('admin.coupons.create'))->assertForbidden();
    $this->actingAs($this->student)->post(route('admin.coupons.store'), couponForm())->assertForbidden();
    $this->actingAs($this->student)->put(route('admin.coupons.update', $coupon), couponForm())->assertForbidden();
    $this->actingAs($this->student)->post(route('admin.coupons.toggle', $coupon))->assertForbidden();

    expect(Coupon::count())->toBe(1);
});

it('lists the coupons with their state and uses', function () {
    existingCoupon(['usage_limit' => 10, 'used_count' => 3]);
    existingCoupon(['code' => 'EXPIRED5', 'starts_at' => now()->subWeeks(3), 'ends_at' => now()->subWeek()]);

    $this->actingAs($this->admin)->get(route('admin.coupons.index'))
        ->assertOk()->assertSee('OLD10')->assertSee('Active')->assertSee('Used 3 of 10')
        ->assertSee('EXPIRED5')->assertSee('Expired');
});

it('creates a coupon, storing the code in capitals and remembering who made it', function () {
    $this->actingAs($this->admin)->post(route('admin.coupons.store'), couponForm())
        ->assertRedirect(route('admin.coupons.index'));

    $coupon = Coupon::sole();
    expect($coupon->code)->toBe('WELCOME20')
        ->and($coupon->discount_value)->toBe('20.00')
        ->and($coupon->max_discount)->toBe('200.00')
        ->and($coupon->min_order_amount)->toBe('500.00')
        ->and($coupon->usage_limit)->toBe(100)
        ->and($coupon->created_by)->toBe($this->admin->id);
});

it('drops the cap on a fixed-amount coupon', function () {
    $this->actingAs($this->admin)->post(route('admin.coupons.store'), couponForm(['discount_type' => 'fixed', 'discount_value' => 75]));

    expect(Coupon::sole()->max_discount)->toBeNull();
});

it('rejects bad coupon forms with a message on the field', function (array $bad, string $field) {
    $this->actingAs($this->admin)->post(route('admin.coupons.store'), couponForm($bad))->assertSessionHasErrors($field);

    expect(Coupon::count())->toBe(0);
})->with([
    'percentage over 100' => [['discount_value' => 150], 'discount_value'],
    'zero discount' => [['discount_value' => 0], 'discount_value'],
    'code with a space' => [['code' => 'BAD CODE'], 'code'],
    'code too short' => [['code' => 'AB'], 'code'],
    'ends before it starts' => [['ends_at' => now()->subDay()->format('Y-m-d\TH:i')], 'ends_at'],
    'no dates' => [['starts_at' => null, 'ends_at' => null], 'starts_at'],
    'zero uses allowed' => [['usage_limit' => 0], 'usage_limit'],
    'unknown kind' => [['discount_type' => 'free'], 'discount_type'],
]);

it('refuses a code that already exists, in any case', function () {
    existingCoupon(['code' => 'TAKEN']);

    $this->actingAs($this->admin)->post(route('admin.coupons.store'), couponForm(['code' => 'taken']))
        ->assertSessionHasErrors(['code' => 'There is already a coupon with this code.']);
});

it('edits a coupon', function () {
    $coupon = existingCoupon();

    $this->actingAs($this->admin)->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('OLD10');
    $this->actingAs($this->admin)->put(route('admin.coupons.update', $coupon), couponForm(['code' => 'OLD10', 'discount_value' => 15]))
        ->assertRedirect(route('admin.coupons.index'));

    expect($coupon->fresh()->discount_value)->toBe('15.00');
});

it('locks the code once the coupon has been used', function () {
    $coupon = existingCoupon(['used_count' => 2, 'usage_limit' => 10]);

    $this->actingAs($this->admin)->put(route('admin.coupons.update', $coupon), couponForm(['code' => 'RENAMED']));

    expect($coupon->fresh()->code)->toBe('OLD10');
});

it('will not set the limit below the uses so far', function () {
    $coupon = existingCoupon(['used_count' => 5, 'usage_limit' => 10]);

    $this->actingAs($this->admin)->put(route('admin.coupons.update', $coupon), couponForm(['code' => 'OLD10', 'usage_limit' => 3]))
        ->assertSessionHasErrors('usage_limit');

    expect($coupon->fresh()->usage_limit)->toBe(10);
});

it('switches a coupon off and on', function () {
    $coupon = existingCoupon();

    $this->actingAs($this->admin)->post(route('admin.coupons.toggle', $coupon));
    expect($coupon->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)->post(route('admin.coupons.toggle', $coupon));
    expect($coupon->fresh()->is_active)->toBeTrue();
});
