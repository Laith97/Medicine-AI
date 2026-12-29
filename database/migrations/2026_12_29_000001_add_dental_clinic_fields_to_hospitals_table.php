<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hospitals', function (Blueprint $table) {
            if (!Schema::hasColumn('hospitals', 'clinic_type')) {
                $table->string('clinic_type', 32)->default('general')->after('slug')->index();
            }
            if (!Schema::hasColumn('hospitals', 'google_review_url')) {
                $table->string('google_review_url', 500)->nullable()->after('website');
            }
            if (!Schema::hasColumn('hospitals', 'whatsapp_phone')) {
                $table->string('whatsapp_phone', 32)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('hospitals', 'currency')) {
                $table->string('currency', 10)->default('USD')->after('google_review_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hospitals', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('hospitals', 'clinic_type') ? 'clinic_type' : null,
                Schema::hasColumn('hospitals', 'google_review_url') ? 'google_review_url' : null,
                Schema::hasColumn('hospitals', 'whatsapp_phone') ? 'whatsapp_phone' : null,
                Schema::hasColumn('hospitals', 'currency') ? 'currency' : null,
            ]);

            if (!empty($columns)) {
                if (in_array('clinic_type', $columns, true)) {
                    $table->dropIndex(['clinic_type']);
                }
                $table->dropColumn($columns);
            }
        });
    }
};
