<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dental_patient_media')) {
            Schema::table('dental_patient_media', function (Blueprint $table) {
                if (! Schema::hasColumn('dental_patient_media', 'tooth_number')) {
                    $table->unsignedTinyInteger('tooth_number')->nullable()->after('media_type');
                }
                if (! Schema::hasColumn('dental_patient_media', 'annotations')) {
                    $table->json('annotations')->nullable()->after('notes');
                }
                if (! Schema::hasColumn('dental_patient_media', 'calibration_mm_per_px')) {
                    $table->decimal('calibration_mm_per_px', 8, 4)->nullable()->after('annotations');
                }
            });
        }

        if (Schema::hasTable('dental_procedures') && ! Schema::hasColumn('dental_procedures', 'cdt_code')) {
            Schema::table('dental_procedures', function (Blueprint $table) {
                $table->string('cdt_code', 16)->nullable()->after('category');
            });
        }

        if (! Schema::hasTable('dental_perio_charts')) {
            Schema::create('dental_perio_charts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->timestamp('recorded_at');
                $table->json('measurements');
                $table->decimal('bop_percentage', 5, 2)->default(0);
                $table->decimal('plaque_percentage', 5, 2)->default(0);
                $table->unsignedTinyInteger('max_depth_mm')->default(0);
                $table->unsignedSmallInteger('sites_ge_4mm')->default(0);
                $table->unsignedSmallInteger('sites_ge_6mm')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['hospital_id', 'patient_id', 'recorded_at'], 'dpc_clinic_patient_rec_idx');
            });
        }

        if (! Schema::hasTable('dental_specialty_sheets')) {
            Schema::create('dental_specialty_sheets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->string('sheet_type', 24);
                $table->unsignedTinyInteger('tooth_number')->nullable();
                $table->string('title', 255);
                $table->string('status', 24)->default('active');
                $table->date('performed_at')->nullable();
                $table->json('data')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['hospital_id', 'patient_id', 'sheet_type'], 'dss_clinic_patient_type_idx');
            });
        }

        if (! Schema::hasTable('dental_inventory_items')) {
            Schema::create('dental_inventory_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('sku', 64)->nullable();
                $table->string('name', 180);
                $table->string('category', 40)->default('consumables');
                $table->string('unit', 32)->default('box');
                $table->decimal('quantity', 10, 2)->default(0);
                $table->decimal('reorder_level', 10, 2)->default(5);
                $table->decimal('unit_cost', 10, 2)->default(0);
                $table->string('supplier', 160)->nullable();
                $table->string('lot_number', 80)->nullable();
                $table->date('expires_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['hospital_id', 'category'], 'dii_clinic_cat_idx');
                $table->index(['hospital_id', 'expires_at'], 'dii_clinic_exp_idx');
            });
        }

        if (! Schema::hasTable('dental_sterilization_logs')) {
            Schema::create('dental_sterilization_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->string('autoclave_name', 120);
                $table->string('cycle_number', 64);
                $table->string('cycle_type', 24)->default('class_b');
                $table->decimal('temperature_c', 5, 1)->default(134.0);
                $table->decimal('pressure_bar', 4, 2)->default(2.10);
                $table->unsignedSmallInteger('duration_minutes')->default(18);
                $table->string('chemical_indicator', 16)->default('pass');
                $table->string('biological_indicator', 16)->default('pending');
                $table->text('load_contents');
                $table->string('status', 20)->default('passed');
                $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sterilized_at');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['hospital_id', 'sterilized_at'], 'dsl_clinic_sterilized_idx');
            });
        }

        if (! Schema::hasTable('dental_insurance_claims')) {
            Schema::create('dental_insurance_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->foreignId('treatment_plan_id')->nullable()->constrained('dental_treatment_plans')->nullOnDelete();
                $table->string('claim_number', 64);
                $table->string('payer_name', 160);
                $table->string('policy_number', 80);
                $table->string('member_id', 80)->nullable();
                $table->json('items');
                $table->decimal('billed_amount', 10, 2)->default(0);
                $table->decimal('covered_amount', 10, 2)->default(0);
                $table->decimal('patient_portion', 10, 2)->default(0);
                $table->string('status', 24)->default('draft');
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->string('denial_reason', 255)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['hospital_id', 'status'], 'dic_clinic_status_idx');
                $table->index(['hospital_id', 'patient_id'], 'dic_clinic_patient_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_insurance_claims');
        Schema::dropIfExists('dental_sterilization_logs');
        Schema::dropIfExists('dental_inventory_items');
        Schema::dropIfExists('dental_specialty_sheets');
        Schema::dropIfExists('dental_perio_charts');

        if (Schema::hasTable('dental_procedures') && Schema::hasColumn('dental_procedures', 'cdt_code')) {
            Schema::table('dental_procedures', function (Blueprint $table) {
                $table->dropColumn('cdt_code');
            });
        }

        if (Schema::hasTable('dental_patient_media')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('dental_patient_media', 'tooth_number') ? 'tooth_number' : null,
                Schema::hasColumn('dental_patient_media', 'annotations') ? 'annotations' : null,
                Schema::hasColumn('dental_patient_media', 'calibration_mm_per_px') ? 'calibration_mm_per_px' : null,
            ]));
            if (! empty($columns)) {
                Schema::table('dental_patient_media', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
