<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dental_lab_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('tooth_record_id')->nullable()->constrained('dental_tooth_records')->nullOnDelete();
            $table->unsignedTinyInteger('tooth_number')->nullable();
            $table->string('material', 120);
            $table->string('shade', 32)->nullable();
            $table->string('lab_name', 160);
            $table->string('lab_whatsapp', 40)->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 24)->default('sent');
            $table->uuid('public_token')->unique();
            $table->text('notes')->nullable();
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamps();

            $table->index(['hospital_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_lab_orders');
    }
};
