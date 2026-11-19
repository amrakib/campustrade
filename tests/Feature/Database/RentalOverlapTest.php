<?php

use App\Models\Listing;
use App\Models\Rental;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
 * F11: the PostgreSQL exclusion constraint rentals_no_overlap rejects overlapping
 * bookings of the same item. Failing inserts run in DB::transaction() so the
 * savepoint rolls back and the surrounding test transaction stays usable.
 */

function bookRental(Listing $listing, string $start, string $end, array $extra = []): Rental
{
    return DB::transaction(fn () => Rental::factory()
        ->between($start, $end)
        ->create(['listing_id' => $listing->id, ...$extra]));
}

beforeEach(function () {
    $this->camera = Listing::factory()->forRent()->create();
    bookRental($this->camera, '2026-12-10', '2026-12-12');
});

it('rejects a booking that overlaps an existing one', function (string $start, string $end) {
    expect(fn () => bookRental($this->camera, $start, $end))
        ->toThrow(QueryException::class, 'rentals_no_overlap');
})->with([
    'same range' => ['2026-12-10', '2026-12-12'],
    'starts inside' => ['2026-12-11', '2026-12-15'],
    'ends inside' => ['2026-12-08', '2026-12-10'],
    'wraps around' => ['2026-12-01', '2026-12-31'],
]);

it('treats both the start and end day as booked (inclusive range)', function () {
    expect(fn () => bookRental($this->camera, '2026-12-12', '2026-12-13'))->toThrow(QueryException::class);

    expect(bookRental($this->camera, '2026-12-13', '2026-12-14'))->toBeInstanceOf(Rental::class);
});

it('allows overlapping dates on a different item', function () {
    $tent = Listing::factory()->forRent()->create();

    expect(bookRental($tent, '2026-12-10', '2026-12-12'))->toBeInstanceOf(Rental::class);
});

it('frees the dates when a booking is cancelled', function () {
    Rental::where('listing_id', $this->camera->id)->update(['status' => 'cancelled']);

    expect(bookRental($this->camera, '2026-12-10', '2026-12-12'))->toBeInstanceOf(Rental::class);
});

it('identifies the violation so services can show a friendly error', function () {
    try {
        bookRental($this->camera, '2026-12-11', '2026-12-11');
        $this->fail('Expected the overlap to be rejected.');
    } catch (QueryException $e) {
        expect(Rental::isOverlapViolation($e))->toBeTrue();
    }
});

it('rejects an end date before the start date', function () {
    expect(fn () => bookRental($this->camera, '2027-01-05', '2027-01-04'))
        ->toThrow(QueryException::class, 'rentals_dates_ordered');
});

it('counts rental days inclusively', function () {
    expect(Rental::daysBetween(now()->setDate(2026, 12, 1), now()->setDate(2026, 12, 3)))->toBe(3)
        ->and(Rental::daysBetween(now()->setDate(2026, 12, 1), now()->setDate(2026, 12, 1)))->toBe(1);
});
