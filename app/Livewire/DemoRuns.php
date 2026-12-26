<?php

namespace App\Livewire;

use App\Models\DemoRun;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * "Stack status" card on the dashboard. It shows that the scheduler and the
 * queue worker are working, and it updates live when the browser receives the
 * Reverb events that resources/js/echo.js forwards as Livewire events.
 */
class DemoRuns extends Component
{
    public int $runs = 0;

    public ?string $lastRunAt = null;

    public ?string $lastWorker = null;

    public ?string $lastScheduledAt = null;

    public function mount(): void
    {
        $this->refreshRuns();
    }

    #[On('demo-run-recorded')]
    public function runRecorded(): void
    {
        $this->refreshRuns();
    }

    /** @param  array{scheduled_at?: string}  $payload */
    #[On('demo-scheduled')]
    public function scheduled(array $payload): void
    {
        $this->lastScheduledAt = $payload['scheduled_at'] ?? now()->toIso8601String();
    }

    private function refreshRuns(): void
    {
        $last = DemoRun::latest('id')->first();

        $this->runs = (int) DemoRun::count();
        $this->lastRunAt = $last?->created_at?->toIso8601String();
        $this->lastWorker = $last?->worker;
    }
}
