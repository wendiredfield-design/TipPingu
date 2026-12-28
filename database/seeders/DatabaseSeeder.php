<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo creator seeding in production environment.');

            return;
        }

        $user = User::firstOrNew(['email' => 'demo@example.test']);

        if (! $user->exists) {
            $password = env('DEMO_CREATOR_PASSWORD') ?: Str::password(16);
            $user->fill([
                'name' => 'Kreator Demo',
                'password' => $password,
            ])->save();

            if (! env('DEMO_CREATOR_PASSWORD')) {
                $this->command?->info('Demo creator account created (email: demo@example.test, random password generated; set DEMO_CREATOR_PASSWORD in .env to specify one).');
            }
        }

        $creator = $user->creator()->firstOrCreate([], [
            'username' => 'demo',
            'display_name' => 'Kreator Demo',
        ]);

        $this->command?->info("Overlay URL: /overlay/{$creator->overlay_token}");
    }
}
