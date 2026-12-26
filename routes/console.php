<?php

use App\Events\DemoScheduled;
use App\Jobs\RecordDemoRun;
use App\Models\DemoRun;
use App\Support\BroadcastsSafely;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Starter stack demo: once a minute the scheduler announces itself on Reverb and
// enqueues the demo job, which the Horizon worker then processes. It has no
// public trigger. Turn it off with STARTER_DEMO=false on the scheduler service.
if (config('starter.demo')) {
    // The name has to be set first: withoutOverlapping() refuses an unnamed event.
    Schedule::call(function () {
        BroadcastsSafely::send(new DemoScheduled(now()->toIso8601String()));

        RecordDemoRun::dispatch();

        // The dashboard lists the latest runs; older rows would only grow the table.
        DemoRun::query()->where('created_at', '<', now()->subDay())->delete();
    })->everyMinute()->name('starter:demo')->withoutOverlapping()->onOneServer();
}
