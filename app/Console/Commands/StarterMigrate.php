<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Runs once at the start of the web service: migrate the database, seed the
 * administrator, then set a flag in Valkey that lets the worker, the scheduler
 * and Reverb start. On a fresh deployment Postgres is still initialising when
 * the containers first start, so the entrypoint has already waited for it.
 */
class StarterMigrate extends Command
{
    /**
     * Cache key of the flag. The cache prefix comes from APP_NAME, which is the
     * same on every application service, so all of them see the same key.
     */
    public const FLAG = 'starter:database-migrated';

    protected $signature = 'starter:migrate';

    protected $description = 'Migrate the database, seed the administrator once, then let the other services start';

    public function handle(): int
    {
        $this->line('Running the database migrations...');

        try {
            $this->call('migrate', ['--force' => true]);
        } catch (Throwable $e) {
            $this->error('ERROR: A database migration failed: '.$e->getMessage());
            $this->line('Next action: read the lines above this one. If this database was created by an older version of the application, its data may not match the new migrations.');

            return self::FAILURE;
        }

        $this->call('starter:seed-admin');

        Cache::forever(self::FLAG, now()->toIso8601String());

        $this->info('The database is ready. The worker, the scheduler and Reverb may start now.');

        return self::SUCCESS;
    }
}
