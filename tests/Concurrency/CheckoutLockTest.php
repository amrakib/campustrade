<?php

use App\Models\Listing;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
 * F7: Listing::lockForCheckout() takes a row lock (SELECT ... FOR UPDATE).
 *
 * This needs a second, independent database session, and that session can only
 * see committed rows. So this suite does NOT use RefreshDatabase: it commits real
 * rows and deletes them afterwards.
 */

beforeEach(function () {
    $this->artisan('migrate', ['--force' => true]);

    config(['database.connections.pgsql_other' => config('database.connections.pgsql')]);
    $this->other = DB::connection('pgsql_other');

    $this->listing = Listing::factory()->create();
});

afterEach(function () {
    DB::connection('pgsql_other')->disconnect();
    $seller = $this->listing->seller;
    $category = $this->listing->category;
    $this->listing->delete();
    $seller->delete();
    $category->delete();
});

it('blocks a second checkout from locking the same listing until the first commits', function () {
    $lockFromOtherSession = fn () => $this->other->select(
        'SELECT id FROM listings WHERE id = ? FOR UPDATE NOWAIT',
        [$this->listing->id],
    );

    DB::transaction(function () use ($lockFromOtherSession) {
        $locked = Listing::lockForCheckout([$this->listing->id]);
        expect($locked)->toHaveCount(1);

        // 55P03 lock_not_available: the other buyer cannot take the row while we hold it.
        expect(fn () => $this->other->transaction($lockFromOtherSession))
            ->toThrow(QueryException::class, '55P03');

        $this->listing->forceFill(['status' => 'reserved'])->save();
    });

    // After commit the lock is released, and the other session sees the reservation.
    $row = $this->other->transaction(fn () => $lockFromOtherSession());
    expect($row)->toHaveCount(1);
    expect($this->other->table('listings')->where('id', $this->listing->id)->value('status'))->toBe('reserved');
});
