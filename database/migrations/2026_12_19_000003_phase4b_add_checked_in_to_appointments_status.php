<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (
            DB::getDriverName() === 'mysql'
            && Schema::hasTable('appointments')
            && Schema::hasColumn('appointments', 'status')
        ) {
            DB::statement(
                "ALTER TABLE appointments MODIFY COLUMN status ENUM('pending','confirmed','checked_in','cancelled','completed','no_show') NOT NULL DEFAULT 'pending'"
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (
            DB::getDriverName() === 'mysql'
            && Schema::hasTable('appointments')
            && Schema::hasColumn('appointments', 'status')
        ) {
            DB::table('appointments')
                ->where('status', 'checked_in')
                ->update(['status' => 'confirmed']);

            DB::statement(
                "ALTER TABLE appointments MODIFY COLUMN status ENUM('pending','confirmed','cancelled','completed','no_show') NOT NULL DEFAULT 'pending'"
            );
        }
    }
};
