<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dental_charts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->string('dentition_type', 16)->default('adult');
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['hospital_id', 'patient_id']);
        });

        Schema::create('dental_treatment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('title')->default('Treatment Plan');
            $table->string('status', 24)->default('active');
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('net_amount', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['hospital_id', 'patient_id', 'status']);
        });

        Schema::create('dental_tooth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
            $table->foreignId('dental_chart_id')->constrained('dental_charts')->cascadeOnDelete();
            $table->foreignId('treatment_plan_id')->nullable()->constrained('dental_treatment_plans')->nullOnDelete();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->unsignedTinyInteger('tooth_number');
            $table->string('surface', 32)->nullable();
            $table->foreignId('procedure_id')->nullable()->constrained('dental_procedures')->nullOnDelete();
            $table->string('procedure_name_snapshot')->nullable();
            $table->string('status', 24)->default('planned');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('shade', 16)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['hospital_id', 'patient_id', 'tooth_number']);
            $table->index(['hospital_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_tooth_records');
        Schema::dropIfExists('dental_treatment_plans');
        Schema::dropIfExists('dental_charts');
    }
};
