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
        if (DB::getDriverName() === 'sqlite' || !Schema::hasTable('users')) {
            return;
        }

        // Modify role enum in-place so existing roles are preserved and sub_user is retained
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'patient', 'doctor', 'hospital_admin', 'sub_user') DEFAULT 'patient'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite' || !Schema::hasTable('users')) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('patient', 'doctor', 'hospital_admin', 'sub_user') DEFAULT 'patient'");
    }
};
