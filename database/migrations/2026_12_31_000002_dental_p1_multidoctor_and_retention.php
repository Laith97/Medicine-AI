<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hospitals')) {
            Schema::table('hospitals', function (Blueprint $table) {
                if (! Schema::hasColumn('hospitals', 'recall_interval_months')) {
                    $table->unsignedTinyInteger('recall_interval_months')->default(6)->after('tax_rate');
                }
                if (! Schema::hasColumn('hospitals', 'auto_reminders_enabled')) {
                    $table->boolean('auto_reminders_enabled')->default(true)->after('recall_interval_months');
                }
            });
        }

        if (Schema::hasTable('dental_treatment_plans')) {
            Schema::table('dental_treatment_plans', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_treatment_plans', 'option_group_id')) {
                    $table->string('option_group_id', 64)->nullable()->index()->after('title');
                }
                if (! Schema::hasColumn('dental_treatment_plans', 'option_label')) {
                    $table->string('option_label', 64)->nullable()->after('option_group_id');
                }
                if (! Schema::hasColumn('dental_treatment_plans', 'is_accepted')) {
                    $table->boolean('is_accepted')->default(false)->after('status');
                }
                if (! Schema::hasColumn('dental_treatment_plans', 'accepted_at')) {
                    $table->timestamp('accepted_at')->nullable()->after('is_accepted');
                }
            });
        }

        if (Schema::hasTable('dental_tooth_records') && ! Schema::hasColumn('dental_tooth_records', 'phase')) {
            Schema::table('dental_tooth_records', function (Blueprint $table) {
                $table->unsignedTinyInteger('phase')->default(1)->after('status');
            });
        }

        if (Schema::hasTable('dental_lab_orders')) {
            Schema::table('dental_lab_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_lab_orders', 'lab_cost')) {
                    $table->decimal('lab_cost', 10, 2)->default(0)->after('status');
                }
                if (! Schema::hasColumn('dental_lab_orders', 'lab_paid')) {
                    $table->boolean('lab_paid')->default(false)->after('lab_cost');
                }
                if (! Schema::hasColumn('dental_lab_orders', 'lab_paid_at')) {
                    $table->timestamp('lab_paid_at')->nullable()->after('lab_paid');
                }
            });
        }

        if (! Schema::hasTable('dental_expenses')) {
            Schema::create('dental_expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('category', 40);
                $table->string('description', 255);
                $table->string('vendor', 160)->nullable();
                $table->decimal('amount', 10, 2);
                $table->string('payment_method', 16)->default('cash');
                $table->date('expense_date');
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['hospital_id', 'expense_date']);
                $table->index(['hospital_id', 'category']);
            });
        }

        if (! Schema::hasTable('dental_consent_forms')) {
            Schema::create('dental_consent_forms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->foreignId('treatment_plan_id')->nullable()->constrained('dental_treatment_plans')->nullOnDelete();
                $table->string('template_key', 64)->default('general');
                $table->string('title', 255);
                $table->longText('body');
                $table->string('locale', 8)->default('en');
                $table->string('status', 20)->default('pending');
                $table->string('signer_name', 255)->nullable();
                $table->string('signer_relationship', 64)->nullable();
                $table->longText('signature_data')->nullable();
                $table->timestamp('signed_at')->nullable();
                $table->string('signed_ip', 45)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['hospital_id', 'patient_id']);
                $table->index(['hospital_id', 'status']);
            });
        }

        if (! Schema::hasTable('dental_medical_histories')) {
            Schema::create('dental_medical_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->json('conditions')->nullable();
                $table->text('current_medications')->nullable();
                $table->text('allergies_text')->nullable();
                $table->string('emergency_contact_name', 160)->nullable();
                $table->string('emergency_contact_phone', 40)->nullable();
                $table->string('physician_name', 160)->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['hospital_id', 'patient_id']);
            });
        }

        if (! Schema::hasTable('dental_recall_logs')) {
            Schema::create('dental_recall_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
                $table->string('reminder_type', 32);
                $table->string('channel', 24);
                $table->string('recipient', 160)->nullable();
                $table->text('message')->nullable();
                $table->string('status', 24)->default('sent');
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sent_at');
                $table->timestamps();

                $table->index(['hospital_id', 'patient_id', 'reminder_type'], 'drl_clinic_patient_type_idx');
                $table->index(['hospital_id', 'appointment_id', 'reminder_type'], 'drl_clinic_appt_type_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_recall_logs');
        Schema::dropIfExists('dental_medical_histories');
        Schema::dropIfExists('dental_consent_forms');
        Schema::dropIfExists('dental_expenses');

        if (Schema::hasTable('dental_lab_orders')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('dental_lab_orders', 'lab_cost') ? 'lab_cost' : null,
                Schema::hasColumn('dental_lab_orders', 'lab_paid') ? 'lab_paid' : null,
                Schema::hasColumn('dental_lab_orders', 'lab_paid_at') ? 'lab_paid_at' : null,
            ]));
            if (! empty($columns)) {
                Schema::table('dental_lab_orders', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('dental_tooth_records') && Schema::hasColumn('dental_tooth_records', 'phase')) {
            Schema::table('dental_tooth_records', function (Blueprint $table) {
                $table->dropColumn('phase');
            });
        }

        if (Schema::hasTable('dental_treatment_plans')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('dental_treatment_plans', 'option_group_id') ? 'option_group_id' : null,
                Schema::hasColumn('dental_treatment_plans', 'option_label') ? 'option_label' : null,
                Schema::hasColumn('dental_treatment_plans', 'is_accepted') ? 'is_accepted' : null,
                Schema::hasColumn('dental_treatment_plans', 'accepted_at') ? 'accepted_at' : null,
            ]));
            if (! empty($columns)) {
                Schema::table('dental_treatment_plans', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('hospitals')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('hospitals', 'recall_interval_months') ? 'recall_interval_months' : null,
                Schema::hasColumn('hospitals', 'auto_reminders_enabled') ? 'auto_reminders_enabled' : null,
            ]));
            if (! empty($columns)) {
                Schema::table('hospitals', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
