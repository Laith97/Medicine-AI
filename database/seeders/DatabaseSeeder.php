<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = [
            PermissionSeeder::class,
            NotificationTypeSeeder::class,
            SpecialtySeeder::class,
            AnalyticsSeeder::class,
        ];

        // Demo/test seeders depend on dev-only Faker factories and must never run in production
        if (app()->environment(['local', 'testing'])) {
            $seeders[] = PatientCasesTestSeeder::class;
            $seeders[] = HepDemoSeeder::class;
        }

        $this->call($seeders);
    }
}
