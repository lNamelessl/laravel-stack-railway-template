<div class="flex flex-wrap items-center gap-x-8 gap-y-3 rounded-xl border border-zinc-200 bg-white p-4 text-sm dark:border-zinc-700 dark:bg-zinc-900" data-test="stack-status">
    <div class="grid gap-0.5">
        <span class="font-medium text-zinc-800 dark:text-zinc-100">Queue worker</span>
        <span class="text-zinc-500 dark:text-zinc-400" data-test="demo-run-count">
            @if ($runs === 0)
                no demo job processed yet
            @else
                {{ $runs }} demo job{{ $runs === 1 ? '' : 's' }} processed
            @endif
        </span>
        <span class="text-zinc-500 dark:text-zinc-400">
            @if ($lastRunAt)
                last one {{ \Illuminate\Support\Carbon::parse($lastRunAt)->diffForHumans() }}@if ($lastWorker) on {{ $lastWorker }}@endif
            @else
                waiting for the first one (the scheduler runs it every minute)
            @endif
        </span>
    </div>

    <div class="grid gap-0.5">
        <span class="font-medium text-zinc-800 dark:text-zinc-100">Scheduler</span>
        <span class="text-zinc-500 dark:text-zinc-400" data-test="last-scheduled">
            @if ($lastScheduledAt)
                last tick {{ \Illuminate\Support\Carbon::parse($lastScheduledAt)->diffForHumans() }} (live over Reverb)
            @else
                waiting for the first tick
            @endif
        </span>
    </div>

    @auth
        @if (auth()->user()->isAdmin())
            <a href="{{ url('/horizon') }}" class="ml-auto inline-flex items-center rounded-lg bg-zinc-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-zinc-200 dark:text-zinc-900 dark:hover:bg-zinc-300" data-test="horizon-link">
                Horizon dashboard
            </a>
        @endif
    @endauth
</div>
