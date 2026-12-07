<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\PublicCache;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Model events stay enabled: slugs, postcode normalisation and lead
     * references are generated in model hooks.
     */
    public function run(): void
    {
        $this->call([
            BrandSeeder::class,
            ServiceSeeder::class,
            AreaSeeder::class,
            CoverageRuleSeeder::class,
            PageSeeder::class,
            NavigationSeeder::class,
            HomeContentSeeder::class,
            ServicesContentSeeder::class,
            AreasContentSeeder::class,
            ContactContentSeeder::class,
            ProjectsContentSeeder::class,
            ReviewsContentSeeder::class,
            ProtectionContentSeeder::class,
            GuidesContentSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(DemoContentSeeder::class);

            if (! User::query()->where('email', 'test@example.com')->exists()) {
                User::factory()->admin()->create([
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                ]);
            }
        }

        PublicCache::flush();
    }
}
