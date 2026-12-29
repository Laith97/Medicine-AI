<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dental_patient_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained('hospitals')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('media_type', 24);
            $table->uuid('pair_group_id')->nullable()->index();
            $table->string('title')->nullable();
            $table->string('file_path');
            $table->date('taken_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['hospital_id', 'patient_id', 'media_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_patient_media');
    }
};
