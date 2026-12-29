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
        if (!Schema::hasTable('hospitals')) {
            Schema::create('hospitals', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('zip_code')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('website')->nullable();
                $table->string('logo_path')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'hospital_id')) {
                $table->unsignedBigInteger('hospital_id')->nullable();
                $table->index('hospital_id');
            }
        });

        if (DB::getDriverName() !== 'sqlite') {
            // Add FK only if it does not already exist
            $dbName = DB::getDatabaseName();
            $fkExists = DB::selectOne(
                "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = 'hospital_id'
                 AND REFERENCED_TABLE_NAME = 'hospitals' LIMIT 1",
                [$dbName]
            );
            if (!$fkExists) {
                Schema::table('users', function (Blueprint $table) {
                    $table->foreign('hospital_id')->references('id')->on('hospitals')->onDelete('set null');
                });
            }

            // Modify role enum in-place without dropping the column (preserves existing roles & sub_user)
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('patient', 'doctor', 'admin', 'sub_user', 'hospital_admin') DEFAULT 'patient'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropForeignKeyIfExists('users', 'users_hospital_id_foreign');
        $this->dropIndexIfExists('users', 'users_hospital_id_index');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'hospital_id')) {
                $table->dropColumn('hospital_id');
            }
        });

        if (DB::getDriverName() === 'mysql' && Schema::hasTable('users')) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('patient', 'doctor', 'admin', 'sub_user') DEFAULT 'patient'");
        }

        Schema::dropIfExists('hospitals');
    }

    /**
     * Drop a foreign key constraint if it exists
     */
    private function dropForeignKeyIfExists(string $table, string $foreignKeyName): void
    {
        try {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$foreignKeyName}`");
        } catch (\Exception $e) {
            // Foreign key doesn't exist or another error occurred, continue silently
        }
    }

    /**
     * Drop an index if it exists
     */
    private function dropIndexIfExists(string $table, string $indexName): void
    {
        try {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$indexName}`");
        } catch (\Exception $e) {
            // Index doesn't exist or another error occurred, continue silently
        }
    }
};
