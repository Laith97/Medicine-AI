<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tax tracking on treatment plans
        if (Schema::hasTable('dental_treatment_plans') && ! Schema::hasColumn('dental_treatment_plans', 'tax_amount')) {
            Schema::table('dental_treatment_plans', function (Blueprint $table) {
                $table->decimal('tax_amount', 10, 2)->default(0)->after('discount_amount');
            });
        }

        // 2. Payment links token on installments
        if (Schema::hasTable('dental_installments') && ! Schema::hasColumn('dental_installments', 'payment_token')) {
            Schema::table('dental_installments', function (Blueprint $table) {
                $table->string('payment_token', 64)->nullable()->after('receipt_number');
                $table->unique('payment_token', 'di_payment_token_unique');
            });
        }

        // 3. Prescription templates
        if (! Schema::hasTable('dental_rx_templates')) {
            Schema::create('dental_rx_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('category', 60)->nullable();
                $table->json('items');
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['hospital_id', 'category'], 'drt_clinic_cat_idx');
            });
        }

        // 4. Credit notes (refund ledger documents)
        if (! Schema::hasTable('dental_credit_notes')) {
            Schema::create('dental_credit_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('dental_installment_id')->nullable()->constrained('dental_installments')->nullOnDelete();
                $table->foreignId('dental_installment_payment_id')->nullable()->constrained('dental_installment_payments')->nullOnDelete();
                $table->string('credit_note_number', 64);
                $table->decimal('amount', 10, 2);
                $table->text('reason')->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('issued_at');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['hospital_id', 'credit_note_number'], 'dcn_clinic_number_unique');
                $table->index(['hospital_id', 'issued_at'], 'dcn_clinic_issued_idx');
            });
        }

        // 5. Chair / operatory scheduling
        if (! Schema::hasTable('dental_chairs')) {
            Schema::create('dental_chairs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('code', 40)->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['hospital_id', 'name'], 'dental_chairs_clinic_name_idx');
            });
        }

        if (Schema::hasTable('appointments') && ! Schema::hasColumn('appointments', 'chair_id')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->foreignId('chair_id')
                    ->nullable()
                    ->after('doctor_id')
                    ->constrained('dental_chairs')
                    ->nullOnDelete();
                $table->index(['chair_id', 'appointment_date'], 'appointments_chair_date_idx');
            });
        }

        // 6. Doctor commission rate
        if (Schema::hasTable('doctors') && ! Schema::hasColumn('doctors', 'dental_commission_rate')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->decimal('dental_commission_rate', 5, 2)->default(0)->after('appointment_duration');
            });
        }

        // 7. Shareable pre-visit medical intake token
        if (Schema::hasTable('dental_medical_histories')) {
            Schema::table('dental_medical_histories', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_medical_histories', 'intake_token')) {
                    $table->string('intake_token', 64)->nullable()->after('notes');
                    $table->unique('intake_token', 'dmh_intake_token_unique');
                }
                if (! Schema::hasColumn('dental_medical_histories', 'intake_token_expires_at')) {
                    $table->timestamp('intake_token_expires_at')->nullable()->after('intake_token');
                }
                if (! Schema::hasColumn('dental_medical_histories', 'intake_submitted_at')) {
                    $table->timestamp('intake_submitted_at')->nullable()->after('intake_token_expires_at');
                }
                if (! Schema::hasColumn('dental_medical_histories', 'intake_submitted_ip')) {
                    $table->string('intake_submitted_ip', 45)->nullable()->after('intake_submitted_at');
                }
            });
        }

        // 8. Media visit link & DICOM metadata
        if (Schema::hasTable('dental_patient_media')) {
            Schema::table('dental_patient_media', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_patient_media', 'appointment_id')) {
                    $table->foreignId('appointment_id')
                        ->nullable()
                        ->after('patient_id')
                        ->constrained('appointments')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('dental_patient_media', 'dicom_metadata')) {
                    $table->json('dicom_metadata')->nullable()->after('calibration_mm_per_px');
                }
            });
        }

        // 9. Insurance payer plans, coverage limits, pre-authorization
        if (! Schema::hasTable('dental_payer_plans')) {
            Schema::create('dental_payer_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('payer_code', 40)->nullable();
                $table->decimal('default_coverage_pct', 5, 2)->default(80);
                $table->decimal('annual_max_limit', 10, 2)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['hospital_id', 'name'], 'dental_payer_plans_clinic_name_idx');
            });
        }

        if (Schema::hasTable('dental_insurance_claims')) {
            Schema::table('dental_insurance_claims', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_insurance_claims', 'payer_plan_id')) {
                    $table->foreignId('payer_plan_id')
                        ->nullable()
                        ->after('payer_name')
                        ->constrained('dental_payer_plans')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('dental_insurance_claims', 'coverage_limit')) {
                    $table->decimal('coverage_limit', 10, 2)->nullable()->after('covered_amount');
                }
                if (! Schema::hasColumn('dental_insurance_claims', 'coinsurance_pct')) {
                    $table->decimal('coinsurance_pct', 5, 2)->nullable()->after('coverage_limit');
                }
                if (! Schema::hasColumn('dental_insurance_claims', 'pre_auth_number')) {
                    $table->string('pre_auth_number', 64)->nullable()->after('member_id');
                }
                if (! Schema::hasColumn('dental_insurance_claims', 'pre_auth_status')) {
                    $table->string('pre_auth_status', 24)->default('not_required')->after('pre_auth_number');
                }
                if (! Schema::hasColumn('dental_insurance_claims', 'pre_auth_requested_at')) {
                    $table->timestamp('pre_auth_requested_at')->nullable()->after('pre_auth_status');
                }
                if (! Schema::hasColumn('dental_insurance_claims', 'pre_auth_approved_at')) {
                    $table->timestamp('pre_auth_approved_at')->nullable()->after('pre_auth_requested_at');
                }
                if (! Schema::hasColumn('dental_insurance_claims', 'pre_auth_notes')) {
                    $table->text('pre_auth_notes')->nullable()->after('pre_auth_approved_at');
                }
            });
        }

        // 10. Allow guest appointment reminders in recall log
        if (Schema::hasTable('dental_recall_logs') && Schema::hasColumn('dental_recall_logs', 'patient_id')) {
            Schema::table('dental_recall_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('patient_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dental_recall_logs') && Schema::hasColumn('dental_recall_logs', 'patient_id')) {
            Schema::table('dental_recall_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('patient_id')->nullable(false)->change();
            });
        }

        if (Schema::hasTable('dental_insurance_claims')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('dental_insurance_claims', 'pre_auth_notes') ? 'pre_auth_notes' : null,
                Schema::hasColumn('dental_insurance_claims', 'pre_auth_approved_at') ? 'pre_auth_approved_at' : null,
                Schema::hasColumn('dental_insurance_claims', 'pre_auth_requested_at') ? 'pre_auth_requested_at' : null,
                Schema::hasColumn('dental_insurance_claims', 'pre_auth_status') ? 'pre_auth_status' : null,
                Schema::hasColumn('dental_insurance_claims', 'pre_auth_number') ? 'pre_auth_number' : null,
                Schema::hasColumn('dental_insurance_claims', 'coinsurance_pct') ? 'coinsurance_pct' : null,
                Schema::hasColumn('dental_insurance_claims', 'coverage_limit') ? 'coverage_limit' : null,
            ]));
            if (! empty($columns)) {
                Schema::table('dental_insurance_claims', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
            if (Schema::hasColumn('dental_insurance_claims', 'payer_plan_id')) {
                Schema::table('dental_insurance_claims', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('payer_plan_id');
                });
            }
        }

        Schema::dropIfExists('dental_payer_plans');

        if (Schema::hasTable('dental_patient_media')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('dental_patient_media', 'dicom_metadata') ? 'dicom_metadata' : null,
            ]));
            if (! empty($columns)) {
                Schema::table('dental_patient_media', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
            if (Schema::hasColumn('dental_patient_media', 'appointment_id')) {
                Schema::table('dental_patient_media', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('appointment_id');
                });
            }
        }

        if (Schema::hasTable('dental_medical_histories')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('dental_medical_histories', 'intake_submitted_ip') ? 'intake_submitted_ip' : null,
                Schema::hasColumn('dental_medical_histories', 'intake_submitted_at') ? 'intake_submitted_at' : null,
                Schema::hasColumn('dental_medical_histories', 'intake_token_expires_at') ? 'intake_token_expires_at' : null,
            ]));
            if (Schema::hasColumn('dental_medical_histories', 'intake_token')) {
                $columns[] = 'intake_token';
            }
            if (! empty($columns)) {
                Schema::table('dental_medical_histories', function (Blueprint $table) use ($columns) {
                    $table->dropUnique('dmh_intake_token_unique');
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('doctors') && Schema::hasColumn('doctors', 'dental_commission_rate')) {
            Schema::table('doctors', function (Blueprint $table) {
                $table->dropColumn('dental_commission_rate');
            });
        }

        if (Schema::hasTable('appointments') && Schema::hasColumn('appointments', 'chair_id')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropIndex('appointments_chair_date_idx');
                $table->dropConstrainedForeignId('chair_id');
            });
        }

        Schema::dropIfExists('dental_chairs');
        Schema::dropIfExists('dental_credit_notes');
        Schema::dropIfExists('dental_rx_templates');

        if (Schema::hasTable('dental_installments') && Schema::hasColumn('dental_installments', 'payment_token')) {
            Schema::table('dental_installments', function (Blueprint $table) {
                $table->dropUnique('di_payment_token_unique');
                $table->dropColumn('payment_token');
            });
        }

        if (Schema::hasTable('dental_treatment_plans') && Schema::hasColumn('dental_treatment_plans', 'tax_amount')) {
            Schema::table('dental_treatment_plans', function (Blueprint $table) {
                $table->dropColumn('tax_amount');
            });
        }
    }
};
