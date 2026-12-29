<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $dbName = DB::getDatabaseName();
        $checkinCol = DB::selectOne(
            "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'kiosk_checkins' AND COLUMN_NAME = 'kiosk_session_id'",
            [$dbName]
        );
        $paymentCol = DB::selectOne(
            "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'kiosk_payments' AND COLUMN_NAME = 'kiosk_session_id'",
            [$dbName]
        );

        // Skip if already altered to varchar(128) by 2025_12_09_144414 (prevents MySQL 8 FK ERROR 1832/3780)
        if ($checkinCol && strtolower($checkinCol->COLUMN_TYPE) !== 'varchar(128)') {
            DB::statement('ALTER TABLE kiosk_checkins MODIFY kiosk_session_id VARCHAR(128) NOT NULL');
        }
        if ($paymentCol && strtolower($paymentCol->COLUMN_TYPE) !== 'varchar(128)') {
            DB::statement('ALTER TABLE kiosk_payments MODIFY kiosk_session_id VARCHAR(128) NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            // Drop foreign key constraints before modifying columns
            DB::statement('ALTER TABLE kiosk_checkins DROP FOREIGN KEY kiosk_checkins_kiosk_session_id_foreign');
        } catch (\Exception $e) {
            // Foreign key might not exist, continue
        }

        try {
            DB::statement('ALTER TABLE kiosk_payments DROP FOREIGN KEY kiosk_payments_kiosk_session_id_foreign');
        } catch (\Exception $e) {
            // Foreign key might not exist, continue
        }

        // Revert columns back to bigInteger
        DB::statement('ALTER TABLE kiosk_checkins MODIFY kiosk_session_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE kiosk_payments MODIFY kiosk_session_id BIGINT UNSIGNED NOT NULL');

        // Recreate foreign key constraints if the referenced columns exist
        try {
            DB::statement('ALTER TABLE kiosk_checkins ADD CONSTRAINT kiosk_checkins_kiosk_session_id_foreign FOREIGN KEY (kiosk_session_id) REFERENCES kiosk_sessions(id)');
        } catch (\Exception $e) {
            // Constraint might already exist or reference might not exist, continue
        }

        try {
            DB::statement('ALTER TABLE kiosk_payments ADD CONSTRAINT kiosk_payments_kiosk_session_id_foreign FOREIGN KEY (kiosk_session_id) REFERENCES kiosk_sessions(id)');
        } catch (\Exception $e) {
            // Constraint might already exist or reference might not exist, continue
        }
    }
};