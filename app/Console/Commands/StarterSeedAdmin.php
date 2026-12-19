<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates the administrator account once.
 *
 * A marker row in the database (starter_markers) guards the creation, so later
 * starts never create the account again and never reset a password that the
 * user changed. Only the explicit --force option resets the password.
 *
 * The sign-in details are printed to the deploy log with a change-it-now line.
 * While the password is still the generated one, every start repeats the
 * banner so the latest deploy log always shows it; once it is changed, the
 * log says so and prints nothing.
 */
class StarterSeedAdmin extends Command
{
    public const MARKER = 'administrator-seeded';

    protected $signature = 'starter:seed-admin
        {--force : Reset the administrator\'s password to the current ADMIN_PASSWORD}';

    protected $description = 'Create the administrator account once; never resets a password that was changed';

    public function handle(): int
    {
        $email = (string) config('starter.admin.email');
        $password = (string) config('starter.admin.password');
        $generated = false;

        if ($password === '') {
            $password = Str::password(length: 24);
            $generated = true;
        }

        $seeded = DB::table('starter_markers')->where('name', self::MARKER)->exists();
        $admin = User::where('email', $email)->first();

        if ($seeded && ! $this->option('force')) {
            if ($admin !== null && $admin->isAdmin() && Hash::check($password, $admin->password)) {
                $this->banner($email, $password, 'The account exists and the password is still the generated one.');
            } else {
                $this->line('The administrator account exists and its password was changed. Nothing to do.');
            }

            return self::SUCCESS;
        }

        $created = $admin === null;

        if ($created) {
            $admin = new User;
            $admin->forceFill([
                'name' => (string) config('starter.admin.name'),
                'email' => $email,
                'email_verified_at' => now(),
            ]);
        }

        $admin->forceFill(['password' => $password, 'is_admin' => true])->save();

        DB::table('starter_markers')->upsert([
            'name' => self::MARKER,
            'created_at' => now(),
            'updated_at' => now(),
        ], ['name']);

        if ($created) {
            $note = 'The account was just created.';
        } else {
            $note = 'The password was reset with --force.';
        }

        $this->banner($email, $password, $note);

        if ($generated) {
            $this->line('ADMIN_PASSWORD is not set on this service, so a random password was generated. Set ADMIN_PASSWORD, then run: php artisan starter:seed-admin --force');
        }

        return self::SUCCESS;
    }

    private function banner(string $email, string $password, string $note): void
    {
        $url = rtrim((string) config('app.url'), '/');
        $bar = str_repeat('=', 72);

        $this->line('');
        $this->line($bar);
        $this->line('  LARAVEL PRODUCTION STACK - ADMINISTRATOR SIGN-IN');
        $this->line('  '.$note);
        $this->line('  Sign in:           '.$url.'/login');
        $this->line('  Email:             '.$email);
        $this->line('  Password:          '.$password);
        $this->line('  Horizon dashboard: '.$url.'/horizon   (this account only)');
        $this->line('  CHANGE THE PASSWORD NOW: '.$url.'/settings/security');
        $this->line('  This password is shown in the deploy log until you change it.');
        $this->line('  Never rotate APP_KEY: it encrypts everything this application stores.');
        $this->line($bar);
        $this->line('');
    }
}
