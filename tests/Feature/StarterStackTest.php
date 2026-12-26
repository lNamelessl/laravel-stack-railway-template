<?php

namespace Tests\Feature;

use App\Events\DemoRunRecorded;
use App\Jobs\RecordDemoRun;
use App\Models\DemoRun;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Mockery;
use RuntimeException;
use Tests\TestCase;

/**
 * The starter stack additions: the seeded administrator, the Horizon gate and
 * the per-minute demo task.
 */
class StarterStackTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_administrator_is_seeded_once_and_marked_as_admin(): void
    {
        config([
            'starter.admin.password' => 'correct-horse-battery-staple',
            'app.url' => 'https://example.test',
        ]);

        $this->assertSame(0, Artisan::call('starter:seed-admin'));
        $this->assertSame(0, Artisan::call('starter:seed-admin'));

        $admin = User::where('email', 'admin@example.com')->sole();

        $this->assertSame(1, User::count());
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('correct-horse-battery-staple', $admin->password));
        $this->assertDatabaseHas('starter_markers', ['name' => 'administrator-seeded']);
    }

    public function test_seeding_never_resets_a_password_that_was_changed(): void
    {
        config(['starter.admin.password' => 'generated-password-123']);
        Artisan::call('starter:seed-admin');

        $admin = User::where('email', 'admin@example.com')->sole();
        $admin->forceFill(['password' => 'my-own-password-456'])->save();

        Artisan::call('starter:seed-admin');

        $this->assertTrue(Hash::check('my-own-password-456', $admin->fresh()->password));
    }

    public function test_the_banner_tells_the_user_to_change_the_password(): void
    {
        config([
            'starter.admin.password' => 'generated-password-123',
            'app.url' => 'https://example.test/',
        ]);

        Artisan::call('starter:seed-admin');
        $output = Artisan::output();

        $this->assertStringContainsString('CHANGE THE PASSWORD NOW: https://example.test/settings/security', $output);
        $this->assertStringContainsString('Email:             admin@example.com', $output);
        $this->assertStringContainsString('Horizon dashboard: https://example.test/horizon', $output);
    }

    public function test_the_banner_is_not_printed_once_the_password_was_changed(): void
    {
        config(['starter.admin.password' => 'generated-password-123']);
        Artisan::call('starter:seed-admin');

        User::where('email', 'admin@example.com')->sole()->forceFill(['password' => 'my-own-password-456'])->save();

        Artisan::call('starter:seed-admin');
        $output = Artisan::output();

        $this->assertStringNotContainsString('Password:', $output);
    }

    public function test_only_the_administrator_passes_the_horizon_gate(): void
    {
        $administrator = User::factory()->create();
        $administrator->forceFill(['is_admin' => true])->save();
        $member = User::factory()->create();

        $this->assertTrue(Gate::forUser($administrator)->allows('viewHorizon'));
        $this->assertFalse(Gate::forUser($member)->allows('viewHorizon'));
        $this->assertFalse(Gate::allows('viewHorizon'));
    }

    public function test_the_demo_job_records_a_run_and_broadcasts_it(): void
    {
        // Laravel queues the broadcast through the manager and sends it on the default
        // connection. Only that connection lookup is replaced; queueing runs the real code.
        // Expect exactly one transmission on the public channel, carrying the new row.
        $broadcaster = Mockery::mock(Broadcaster::class);
        $broadcaster->shouldReceive('broadcast')
            ->once()
            ->with(
                Mockery::on(fn (array $channels) => $channels[0]->name === 'demo-runs'),
                DemoRunRecorded::class,
                Mockery::on(fn (array $payload) => is_int($payload['id']) && $payload['worker'] === (gethostname() ?: null) && is_string($payload['ran_at'])),
            );

        $manager = Mockery::mock(BroadcastManager::class.'[connection]', [$this->app]);
        $manager->shouldReceive('connection')->once()->with(null)->andReturn($broadcaster);
        $this->app->instance(BroadcastManager::class, $manager);

        (new RecordDemoRun)->handle();

        $this->assertSame(gethostname() ?: null, DemoRun::sole()->worker);
    }

    public function test_a_failed_broadcast_does_not_fail_the_demo_job(): void
    {
        Broadcast::shouldReceive('event')->andThrow(new RuntimeException('WebSocket server is unreachable'));

        (new RecordDemoRun)->handle();

        $this->assertSame(1, DemoRun::count());
    }

    public function test_the_demo_task_runs_every_minute_when_enabled(): void
    {
        $events = $this->scheduledEvents(demo: true);

        $this->assertCount(1, $events);
        $this->assertSame('starter:demo', $events[0]->description);
        $this->assertSame('* * * * *', $events[0]->expression);
        $this->assertTrue($events[0]->withoutOverlapping);
        $this->assertTrue($events[0]->onOneServer);
    }

    public function test_nothing_is_scheduled_when_the_demo_is_off(): void
    {
        $this->assertSame([], $this->scheduledEvents(demo: false));
    }

    /**
     * Builds the application's schedule from routes/console.php with the demo
     * flag set as requested, without touching the already running schedule.
     *
     * @return array<int, Event>
     */
    private function scheduledEvents(bool $demo): array
    {
        config(['starter.demo' => $demo]);
        $schedule = new Schedule;
        $this->app->instance(Schedule::class, $schedule);

        require base_path('routes/console.php');

        return $schedule->events();
    }
}
