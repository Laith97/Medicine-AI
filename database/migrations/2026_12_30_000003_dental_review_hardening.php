<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_data') && Schema::hasColumn('patient_data', 'user_id')) {
            if (DB::getDriverName() === 'mysql') {
                $dbName = DB::getDatabaseName();
                $foreignKeys = DB::select(
                    "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'patient_data'
                       AND COLUMN_NAME = 'user_id' AND REFERENCED_TABLE_NAME = 'users'",
                    [$dbName]
                );

                foreach ($foreignKeys as $fk) {
                    DB::statement("ALTER TABLE patient_data DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
                }

                DB::statement('ALTER TABLE patient_data MODIFY COLUMN user_id BIGINT UNSIGNED NULL');

                Schema::table('patient_data', function (Blueprint $table) {
                    $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                });
            } else {
                Schema::table('patient_data', function (Blueprint $table) {
                    $table->unsignedBigInteger('user_id')->nullable()->change();
                });
            }
        }

        if (Schema::hasTable('prescriptions') && ! Schema::hasColumn('prescriptions', 'drug_interaction_status')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->string('drug_interaction_status', 16)->nullable()->after('drug_interaction_severity');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('prescriptions') && Schema::hasColumn('prescriptions', 'drug_interaction_status')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->dropColumn('drug_interaction_status');
            });
        }

        // Intentionally do not restore ON DELETE CASCADE on patient_data.user_id:
        // deleting a staff account must never erase authored clinical data.
    }
};
