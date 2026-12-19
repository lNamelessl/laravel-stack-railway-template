<?php

namespace App\Jobs;

use App\Events\DemoRunRecorded;
use App\Models\DemoRun;
use App\Support\BroadcastsSafely;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Starter stack demo job. The scheduler enqueues one every minute; the Horizon
 * worker processes it, records the run and broadcasts it. It has no public
 * trigger: no route can enqueue it.
 */
class RecordDemoRun implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $run = DemoRun::create(['worker' => gethostname() ?: null]);

        BroadcastsSafely::send(new DemoRunRecorded(
            id: $run->id,
            worker: $run->worker,
            ranAt: $run->created_at?->toIso8601String() ?? '',
        ));
    }
}
