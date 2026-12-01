<?php

namespace App\Services;

use App\Events\LiveUpdate;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Real-time updates over Reverb. Pages mark regions with data-live="topic …"; a nudge names topics, and the
 * browser re-fetches the page and swaps just those regions (resources/js/live.js).
 * - Public "listings.{id}": anyone viewing that listing (no data, only which part changed).
 * - Public "board": a new listing was posted.
 * - Private "App.Models.User.{id}": that student's topics, navbar counts and a short message.
 * Everything is sent after the commit, and a failed broadcast (Reverb not running) is logged, never
 * thrown: the change itself has already happened.
 */
class LiveUpdates
{
    public function __construct(private readonly NavCounts $counts) {}

    /** @param  iterable<int>  $ids  $part: "listing" (status, price, details, offers) or "questions" (F21) */
    public function listings(iterable $ids, string $part = 'listing'): void
    {
        // Reverb takes at most 100 channels per message.
        foreach (collect($ids)->unique()->chunk(100) as $chunk) {
            $this->send(fn () => new LiveUpdate($chunk->map(fn (int $id) => new Channel("listings.{$id}"))->values()->all(), ['part' => $part]));
        }
    }

    /** F1/F2: a new listing is on the board. */
    public function posted(): void
    {
        $this->send(fn () => new LiveUpdate([new Channel('board')], ['posted' => true]));
    }

    /** @param  list<string>  $topics  regions to refresh, e.g. "order:CT-1A2B3C", "offers", "listing:5" */
    public function user(User $user, array $topics, ?string $message = null, ?string $url = null): void
    {
        // Counted when sent, after the commit, so the badges show the new state.
        $this->send(fn () => new LiveUpdate([new PrivateChannel('App.Models.User.'.$user->id)], [
            'topics' => $topics,
            'message' => $message,
            // Path only: the scheduler builds URLs from APP_URL, which a phone on the Wi-Fi can't reach.
            'url' => $url === null ? null : Str::after($url, url('/')),
            'counts' => $this->counts->for($user),
        ]));
    }

    /** @param  callable(): LiveUpdate  $update */
    private function send(callable $update): void
    {
        DB::afterCommit(function () use ($update) {
            try {
                event($update());
            } catch (Throwable $e) {
                report($e);
            }
        });
    }
}
