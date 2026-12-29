<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Forward-only, idempotent Phase 2 database integrity and security hardening.
     * Safe to run on both fresh databases and existing production databases.
     */
    public function up(): void
    {
        $isMysql = DB::getDriverName() === 'mysql';

        // 1. Fact tables: prevent Jan 1, 2027 partition wall (MySQL only)
        if ($isMysql) {
            foreach (['appointments_fact', 'revenue_fact', 'patient_satisfaction_fact'] as $factTable) {
                $this->ensureFuturePartitions($factTable);
            }
        }

        // 2. users table hardening
        if (Schema::hasTable('users')) {
            if ($isMysql) {
                DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'patient', 'doctor', 'hospital_admin', 'sub_user') DEFAULT 'patient'");
            }

            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'deleted_at')) {
                    $table->softDeletes();
                }
                if (!Schema::hasColumn('users', 'analytics_role_id')) {
                    $table->unsignedBigInteger('analytics_role_id')->nullable();
                }
            });

            $this->addIndexIfMissing('users', ['analytics_role_id'], 'users_analytics_role_id_index');
            $this->addIndexIfMissing('users', ['stripe_customer_id'], 'users_stripe_customer_id_index');
            $this->addIndexIfMissing('users', ['hospital_id'], 'users_hospital_id_index');

            if ($isMysql && Schema::hasTable('hospitals') && Schema::hasColumn('users', 'hospital_id')) {
                if (!$this->hasForeignKey('users', 'hospital_id', 'hospitals')) {
                    // Clean orphaned hospital_id references before adding FK
                    DB::statement('UPDATE users SET hospital_id = NULL WHERE hospital_id IS NOT NULL AND hospital_id NOT IN (SELECT id FROM hospitals)');
                    Schema::table('users', function (Blueprint $table) {
                        $table->foreign('hospital_id')->references('id')->on('hospitals')->onDelete('set null');
                    });
                }
            }
        }

        // 3. doctors table columns skipped by out-of-order 2024_01_15_000006 migration
        if (Schema::hasTable('doctors')) {
            Schema::table('doctors', function (Blueprint $table) {
                if (!Schema::hasColumn('doctors', 'verification_notes')) {
                    $table->text('verification_notes')->nullable();
                }
            });
            $this->addIndexIfMissing('doctors', ['is_verified'], 'doctors_is_verified_index');
        }

        // 4. Encrypted columns & SoftDeletes alignment
        if (Schema::hasTable('eligibility_checks')) {
            Schema::table('eligibility_checks', function (Blueprint $table) {
                if (!Schema::hasColumn('eligibility_checks', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
            if ($isMysql && Schema::hasColumn('eligibility_checks', 'response_data')) {
                DB::statement('ALTER TABLE eligibility_checks MODIFY COLUMN response_data LONGTEXT NULL');
            }
        }

        if (Schema::hasTable('patient_insurances')) {
            // Drop unusable index on randomized AES-CBC policy_number ciphertext
            $this->dropIndexOnColumnIfExists('patient_insurances', 'policy_number');

            if ($isMysql) {
                if (Schema::hasColumn('patient_insurances', 'policy_number')) {
                    DB::statement('ALTER TABLE patient_insurances MODIFY COLUMN policy_number TEXT NULL');
                }
                if (Schema::hasColumn('patient_insurances', 'subscriber_id')) {
                    DB::statement('ALTER TABLE patient_insurances MODIFY COLUMN subscriber_id TEXT NULL');
                }
                if (Schema::hasColumn('patient_insurances', 'copay_info')) {
                    DB::statement('ALTER TABLE patient_insurances MODIFY COLUMN copay_info LONGTEXT NULL');
                }
                if (Schema::hasColumn('patient_insurances', 'deductible_info')) {
                    DB::statement('ALTER TABLE patient_insurances MODIFY COLUMN deductible_info LONGTEXT NULL');
                }
            }

            Schema::table('patient_insurances', function (Blueprint $table) {
                if (!Schema::hasColumn('patient_insurances', 'policy_number_hash')) {
                    $table->string('policy_number_hash', 64)->nullable();
                }
            });
            $this->addIndexIfMissing('patient_insurances', ['policy_number_hash'], 'patient_insurances_policy_number_hash_index');
        }

        if (Schema::hasTable('insurance_providers') && $isMysql && Schema::hasColumn('insurance_providers', 'api_key')) {
            DB::statement('ALTER TABLE insurance_providers MODIFY COLUMN api_key TEXT NULL');
        }

        if (Schema::hasTable('google_accounts') && $isMysql) {
            if (Schema::hasColumn('google_accounts', 'access_token')) {
                DB::statement('ALTER TABLE google_accounts MODIFY COLUMN access_token TEXT NULL');
            }
            if (Schema::hasColumn('google_accounts', 'refresh_token')) {
                DB::statement('ALTER TABLE google_accounts MODIFY COLUMN refresh_token TEXT NULL');
            }
        }

        // 5. High-traffic missing indexes
        if (Schema::hasTable('audit_logs') && Schema::hasColumn('audit_logs', 'model_type') && Schema::hasColumn('audit_logs', 'model_id')) {
            $this->addIndexIfMissing('audit_logs', ['model_type', 'model_id'], 'audit_logs_model_type_model_id_index');
        }
        $this->addIndexIfMissing('stripe_invoices', ['stripe_session_id'], 'stripe_invoices_stripe_session_id_index');
        $this->addIndexIfMissing('appointments', ['payment_intent_id'], 'appointments_payment_intent_id_index');
        $this->addIndexIfMissing('appointments', ['meeting_id'], 'appointments_meeting_id_index');
        $this->addIndexIfMissing('claims', ['clearinghouse_claim_id'], 'claims_clearinghouse_claim_id_index');

        foreach (['subscriptions', 'waitlists', 'clinical_alerts', 'voice_transcriptions', 'documents'] as $statusTable) {
            $this->addIndexIfMissing($statusTable, ['status'], "{$statusTable}_status_index");
        }

        // 6. Replace destructive ON DELETE CASCADE with ON DELETE RESTRICT on clinical & financial audit trails
        if ($isMysql) {
            $protectedFks = [
                ['doctors', 'specialty_id', 'specialties', 'id'],
                ['prescriptions', 'appointment_id', 'appointments', 'id'],
                ['diagnoses', 'appointment_id', 'appointments', 'id'],
                ['stripe_invoices', 'user_id', 'users', 'id'],
                ['subscriptions', 'user_id', 'users', 'id'],
                ['claims', 'patient_id', 'users', 'id'],
                ['kiosk_payments', 'appointment_id', 'appointments', 'id'],
            ];

            foreach ($protectedFks as [$table, $column, $refTable, $refColumn]) {
                $this->convertCascadeFkToRestrict($table, $column, $refTable, $refColumn);
            }
        }
    }

    /**
     * Reverse the migrations (intentionally non-destructive for data/security hardening).
     */
    public function down(): void
    {
        // Forward-only hardening migration: reversing encryption/RESTRICT/partitions risks data loss.
    }

    private function ensureFuturePartitions(string $table): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        $dbName = DB::getDatabaseName();
        $partitions = DB::select(
            "SELECT PARTITION_NAME FROM INFORMATION_SCHEMA.PARTITIONS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND PARTITION_NAME IS NOT NULL",
            [$dbName, $table]
        );

        if (empty($partitions)) {
            return; // Table is not partitioned (e.g., created in testing env)
        }

        $existingNames = array_map(fn ($row) => $row->PARTITION_NAME, $partitions);
        if (in_array('p_future', $existingNames, true)) {
            return;
        }

        $toAdd = [];
        if (!in_array('p2027', $existingNames, true)) {
            $toAdd[] = 'PARTITION p2027 VALUES LESS THAN (2028)';
        }
        $toAdd[] = 'PARTITION p_future VALUES LESS THAN MAXVALUE';

        try {
            DB::statement("ALTER TABLE `{$table}` ADD PARTITION (" . implode(', ', $toAdd) . ')');
        } catch (\Throwable $e) {
            Log::warning("Failed to add future partitions to {$table}: " . $e->getMessage());
        }
    }

    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return;
            }
        }

        if (DB::getDriverName() === 'mysql') {
            $dbName = DB::getDatabaseName();
            $exists = DB::selectOne(
                "SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1",
                [$dbName, $table, $indexName]
            );
            if ($exists) {
                return;
            }

            // Also skip if an identical single-column non-unique index already exists under another name
            if (count($columns) === 1) {
                $sameColIdx = DB::selectOne(
                    "SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS
                     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND SEQ_IN_INDEX = 1
                     GROUP BY INDEX_NAME
                     HAVING COUNT(*) = 1 LIMIT 1",
                    [$dbName, $table, $columns[0]]
                );
                if ($sameColIdx) {
                    return;
                }
            }
        } elseif (Schema::hasIndex($table, $indexName)) {
            return;
        }

        try {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
                $blueprint->index($columns, $indexName);
            });
        } catch (\Throwable $e) {
            Log::warning("Could not add index {$indexName} on {$table}: " . $e->getMessage());
        }
    }

    private function dropIndexOnColumnIfExists(string $table, string $column): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $dbName = DB::getDatabaseName();
        $indexes = DB::select(
            "SELECT DISTINCT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND INDEX_NAME != 'PRIMARY'",
            [$dbName, $table, $column]
        );

        foreach ($indexes as $index) {
            try {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$index->INDEX_NAME}`");
            } catch (\Throwable $e) {
                Log::warning("Could not drop index {$index->INDEX_NAME} on {$table}: " . $e->getMessage());
            }
        }
    }

    private function hasForeignKey(string $table, string $column, string $refTable): bool
    {
        $dbName = DB::getDatabaseName();
        $fk = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ? LIMIT 1",
            [$dbName, $table, $column, $refTable]
        );

        return $fk !== null;
    }

    private function convertCascadeFkToRestrict(string $table, string $column, string $refTable, string $refColumn): void
    {
        if (!Schema::hasTable($table) || !Schema::hasTable($refTable) || !Schema::hasColumn($table, $column)) {
            return;
        }

        $dbName = DB::getDatabaseName();
        $fk = DB::selectOne(
            "SELECT kcu.CONSTRAINT_NAME, rc.DELETE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE kcu
             JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS rc
               ON rc.CONSTRAINT_SCHEMA = kcu.TABLE_SCHEMA
              AND rc.TABLE_NAME = kcu.TABLE_NAME
              AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE kcu.TABLE_SCHEMA = ? AND kcu.TABLE_NAME = ? AND kcu.COLUMN_NAME = ? AND kcu.REFERENCED_TABLE_NAME = ?
             LIMIT 1",
            [$dbName, $table, $column, $refTable]
        );

        if (!$fk || strtoupper($fk->DELETE_RULE) !== 'CASCADE') {
            return;
        }

        $constraintName = $fk->CONSTRAINT_NAME;

        try {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraintName}`");
            DB::statement(
                "ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraintName}` FOREIGN KEY (`{$column}`) REFERENCES `{$refTable}`(`{$refColumn}`) ON DELETE RESTRICT"
            );
        } catch (\Throwable $e) {
            Log::warning("Could not convert FK {$constraintName} on {$table}.{$column} to RESTRICT: " . $e->getMessage());
        }
    }
};
