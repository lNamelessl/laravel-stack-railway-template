<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Runs at the start of the worker, the scheduler and Reverb: wait, with a
 * bound, until the web service has run the migrations (it sets a flag in
 * Valkey). If the flag is missing for a while, for example because Valkey
 * restarted, the database itself is consulted: when no migration is pending
 * the service starts anyway.
 */
class StarterWaitMigrated extends Command
{
    protected $signature = 'starter:wait-migrated
        {--timeout=240 : Seconds to wait for the web service before giving up}';

    protected $description = 'Wait until the web service has run the database migrations';

    public function handle(): int
    {
        $timeout = max(1, (int) $this->option('timeout'));
        $deadline = now()->addSeconds($timeout);
        $graceEnd = now()->addSeconds(15);
        $shown = false;

        while (Cache::get(StarterMigrate::FLAG) === null) {
            if (! $shown) {
                $this->line('Waiting for the web service to run the database migrations...');
                $shown = true;
            }

            if (now()->isAfter($graceEnd) && $this->nothingIsPending()) {
                $this->line('No migration is pending (the flag in Valkey was missing). Starting anyway.');
                Cache::forever(StarterMigrate::FLAG, now()->toIso8601String());

                return self::SUCCESS;
            }

            if (now()->isAfter($deadline)) {
                $this->error('ERROR: The database migrations did not finish within '.$timeout.' seconds.');
                $this->line('Next action: open the Deploy Logs of the web service of this project. It runs the migrations at startup, and its log says what went wrong.');

                return self::FAILURE;
            }

            sleep(2);
        }

        $this->line('The database is migrated. Starting.');

        return self::SUCCESS;
    }

    private function nothingIsPending(): bool
    {
        try {
            $migrator = app('migrator');

            if (! $migrator->repositoryExists()) {
                return false;
            }

            $files = $migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')]));

            return array_diff(array_keys($files), $migrator->getRepository()->getRan()) === [];
        } catch (Throwable) {
            return false;
        }
    }
}
