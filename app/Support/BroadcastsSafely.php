<?php

namespace App\Support;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Throwable;

/**
 * Broadcasting that never takes the caller down.
 *
 * Reverb is an optional part of the stack: a user may delete the Reverb service.
 * The demo job and the scheduler must keep working when nobody is listening, so a
 * failed broadcast is logged once per failure and otherwise ignored.
 */
final class BroadcastsSafely
{
    public static function send(ShouldBroadcast $event): bool
    {
        try {
            broadcast($event);

            return true;
        } catch (Throwable $e) {
            logger()->warning('Could not broadcast {event} to the WebSocket server: {reason}', [
                'event' => $event::class,
                'reason' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
