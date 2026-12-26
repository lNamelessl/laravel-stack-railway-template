<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Sent by the queue worker right after the demo job recorded its run.
 *
 * It goes out on a public channel on purpose: the payload is a row number and a
 * timestamp, nothing private. It is the live proof that worker, Reverb and the
 * browser are connected. ShouldBroadcastNow makes the sending process talk to
 * Reverb itself instead of queuing a second job.
 */
class DemoRunRecorded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly int $id,
        public readonly ?string $worker,
        public readonly string $ranAt,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('demo-runs')];
    }

    /** @return array{id: int, worker: string|null, ran_at: string} */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->id,
            'worker' => $this->worker,
            'ran_at' => $this->ranAt,
        ];
    }
}
