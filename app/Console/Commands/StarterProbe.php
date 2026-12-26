<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Readiness probe used by the container entrypoint: exits 0 when the cache
 * (Valkey) and the database (Postgres) both answer, 1 with a plain reason when
 * one of them does not. The entrypoint runs it in a loop with a deadline.
 */
class StarterProbe extends Command
{
    protected $signature = 'starter:probe';

    protected $description = 'Check that the cache and the database answer';

    public function handle(): int
    {
        $problems = [];

        if (($problem = $this->checkCache()) !== null) {
            $problems[] = 'cache: '.$problem;
        }

        if (($problem = $this->checkDatabase()) !== null) {
            $problems[] = 'database: '.$problem;
        }

        if ($problems !== []) {
            foreach ($problems as $problem) {
                $this->line($problem);
            }

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function checkCache(): ?string
    {
        $store = Cache::store();

        if (! method_exists($store, 'connection')) {
            return null;
        }

        try {
            $store->connection()->ping();

            return null;
        } catch (Throwable $e) {
            return $this->plainReason($e->getMessage(), [
                'NOAUTH' => 'Valkey asks for the password that should be in REDIS_PASSWORD.',
                'WRONGPASS' => 'The password in REDIS_PASSWORD does not match this project\'s Valkey service.',
                'invalid password' => 'The password in REDIS_PASSWORD does not match this project\'s Valkey service.',
                'connection refused' => 'Valkey is not accepting connections yet (it may still be starting).',
                'timed out' => 'Valkey did not answer in time.',
                'php_network_getaddresses' => 'The Valkey host in REDIS_HOST was not found on the private network.',
                'name or service not known' => 'The Valkey host in REDIS_HOST was not found on the private network.',
            ]);
        }
    }

    private function checkDatabase(): ?string
    {
        try {
            DB::connection()->getPdo();
            DB::select('select 1');

            return null;
        } catch (Throwable $e) {
            return $this->plainReason($e->getMessage(), [
                'password authentication failed' => 'The password in DB_URL does not match this project\'s Postgres service.',
                'authentication failed' => 'The credentials in DB_URL were refused by Postgres.',
                'database "' => 'The database named in DB_URL does not exist on the Postgres server.',
                'role "' => 'The user named in DB_URL does not exist on the Postgres server.',
                'connection refused' => 'Postgres is not accepting connections yet (it may still be starting).',
                'could not connect' => 'Postgres is not accepting connections yet (it may still be starting).',
                'timeout expired' => 'Postgres did not answer in time.',
                'php_network_getaddresses' => 'The host in DB_URL was not found on the private network.',
                'name or service not known' => 'The host in DB_URL was not found on the private network.',
            ]);
        }
    }

    /**
     * Turn a driver error into a sentence, keeping the driver's own words in
     * brackets so the log still shows the technical cause.
     *
     * @param  array<string, string>  $known  driver message fragment => plain-language cause
     */
    private function plainReason(string $message, array $known): string
    {
        $short = trim((string) preg_replace('/\s+/', ' ', $message));

        if (mb_strlen($short) > 240) {
            $short = mb_substr($short, 0, 237).'...';
        }

        foreach ($known as $needle => $reason) {
            if (mb_stripos($message, $needle) !== false) {
                return $reason.' ('.$short.')';
            }
        }

        return $short;
    }
}
