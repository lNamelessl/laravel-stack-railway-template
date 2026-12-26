<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Sent by the scheduler once a minute, right before it enqueues the demo job.
 * Public channel, no private data: it shows that the scheduler service is alive.
 */
class DemoScheduled implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly string $scheduledAt) {}

    public function broadcastOn(): array
    {
        return [new Channel('demo-runs')];
    }

    /** @return array{scheduled_at: string} */
    public function broadcastWith(): array
    {
        return ['scheduled_at' => $this->scheduledAt];
    }
}
