<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $addedAny = false;

        Schema::table('users', function (Blueprint $table) use (&$addedAny) {
            if (!Schema::hasColumn('users', 'primary_doctor_id')) {
                $table->unsignedBigInteger('primary_doctor_id')->nullable()->after('role');
                $table->foreign('primary_doctor_id')->references('id')->on('users')->onDelete('set null');
                $addedAny = true;
            }
            if (!Schema::hasColumn('users', 'parent_user_id')) {
                $table->unsignedBigInteger('parent_user_id')->nullable()->after('primary_doctor_id');
                $table->foreign('parent_user_id')->references('id')->on('users')->onDelete('cascade');
                $addedAny = true;
            }
            if (!Schema::hasColumn('users', 'sub_user_role')) {
                $table->string('sub_user_role')->nullable()->after('parent_user_id');
            }
            if (!Schema::hasColumn('users', 'is_sub_user')) {
                $table->boolean('is_sub_user')->default(false)->after('sub_user_role');
            }
        });

        if ($addedAny && DB::getDriverName() === 'mysql') {
            $dbName = DB::getDatabaseName();
            if (!DB::selectOne("SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND INDEX_NAME = 'users_role_primary_doctor_id_index' LIMIT 1", [$dbName])) {
                Schema::table('users', fn (Blueprint $table) => $table->index(['role', 'primary_doctor_id']));
            }
            if (!DB::selectOne("SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND INDEX_NAME = 'users_parent_user_id_is_sub_user_index' LIMIT 1", [$dbName])) {
                Schema::table('users', fn (Blueprint $table) => $table->index(['parent_user_id', 'is_sub_user']));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally non-destructive: columns are owned by 2025_07_30_190139 and 2025_08_05_065829.
    }
};
