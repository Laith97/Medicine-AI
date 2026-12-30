<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ensure Dental Clinic Mode specialties exist for specialty pickers and
     * User::isDentalClinicUser() detection.
     */
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('specialties')) {
            return;
        }

        foreach (['dental' => 'Dental', 'dentistry' => 'Dentistry', 'dentist' => 'Dentist'] as $slug => $name) {
            $exists = DB::table('specialties')
                ->where('slug', $slug)
                ->orWhere('name', $name)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('specialties')->insert([
                'name' => $name,
                'slug' => $slug,
                'description' => 'Dental Clinic Mode specialty',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('specialties')) {
            return;
        }

        $slugs = ['dental', 'dentistry', 'dentist'];
        $usedIds = DB::table('doctors')
            ->whereIn('specialty_id', DB::table('specialties')->whereIn('slug', $slugs)->select('id'))
            ->pluck('specialty_id')
            ->all();

        DB::table('specialties')
            ->whereIn('slug', $slugs)
            ->whereNotIn('id', $usedIds)
            ->delete();
    }
};
