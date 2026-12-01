<?php

use Illuminate\Support\Facades\DB;

/*
 * Times are stored as timestamptz but Laravel writes them without an offset, so Postgres reads them in its
 * session time zone. Pinning the session to the app's zone keeps every machine the same: on a server left
 * at UTC, holds, offers and meetups would otherwise be 6 hours off.
 */
it('runs the database session in the app time zone', function () {
    expect(config('database.connections.pgsql.timezone'))->toBe(config('app.timezone'))
        ->and(DB::selectOne('show timezone')->TimeZone)->toBe(config('app.timezone'));
});
