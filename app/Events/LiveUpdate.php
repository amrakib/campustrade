<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * One live nudge to the browsers listening on these channels (resources/js/live.js listens for ".live").
 * Sent now, not queued, so no queue worker is needed; LiveUpdates sends it only after the commit.
 */
class LiveUpdate implements ShouldBroadcastNow
{
    /**
     * @param  list<Channel>  $channels
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private readonly array $channels, private readonly array $payload) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        return $this->channels;
    }

    public function broadcastAs(): string
    {
        return 'live';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
