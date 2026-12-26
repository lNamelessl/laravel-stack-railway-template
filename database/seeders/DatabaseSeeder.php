<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Starter stack change: the local test account is also the administrator, so
        // `php artisan migrate:fresh --seed` gives access to the Horizon dashboard.
        // Deployments do not run this seeder; they use `starter:seed-admin` instead.
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $user->forceFill(['is_admin' => true])->save();
    }
}
