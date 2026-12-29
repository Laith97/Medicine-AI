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
        if (Schema::hasTable('claims') && !Schema::hasColumn('claims', 'hospital_id')) {
            Schema::table('claims', function (Blueprint $table) {
                $table->foreignId('hospital_id')->nullable()->after('doctor_id')->constrained('hospitals')->nullOnDelete();
                $table->index(['hospital_id', 'claim_status']);
            });

            DB::statement(
                'UPDATE claims c
                 INNER JOIN users u ON u.id = c.doctor_id
                 SET c.hospital_id = u.hospital_id
                 WHERE c.hospital_id IS NULL AND u.hospital_id IS NOT NULL'
            );
        }

        if (Schema::hasTable('patient_insurances') && !Schema::hasColumn('patient_insurances', 'card_path')) {
            Schema::table('patient_insurances', function (Blueprint $table) {
                $table->string('card_path', 500)->nullable()->after('deductible_info');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('claims') && Schema::hasColumn('claims', 'hospital_id')) {
            Schema::table('claims', function (Blueprint $table) {
                $table->dropForeign(['hospital_id']);
                $table->dropIndex(['hospital_id', 'claim_status']);
                $table->dropColumn('hospital_id');
            });
        }

        if (Schema::hasTable('patient_insurances') && Schema::hasColumn('patient_insurances', 'card_path')) {
            Schema::table('patient_insurances', function (Blueprint $table) {
                $table->dropColumn('card_path');
            });
        }
    }
};
