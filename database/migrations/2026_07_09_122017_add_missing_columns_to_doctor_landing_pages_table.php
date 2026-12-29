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
        Schema::table('doctor_landing_pages', function (Blueprint $table) {
            if (! Schema::hasColumn('doctor_landing_pages', 'username')) {
                $table->string('username')->unique()->nullable()->after('doctor_id');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'template')) {
                $table->string('template', 50)->default('template1')->after('username');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'page_title')) {
                $table->string('page_title')->nullable()->after('template');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'page_description')) {
                $table->text('page_description')->nullable()->after('page_title');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'tagline')) {
                $table->string('tagline')->nullable()->after('page_description');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'hero_image')) {
                $table->string('hero_image')->nullable()->after('tagline');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'about_text')) {
                $table->text('about_text')->nullable()->after('hero_image');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'colors')) {
                $table->json('colors')->nullable()->after('about_text');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'section_visibility')) {
                $table->json('section_visibility')->nullable()->after('colors');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'custom_domain')) {
                $table->string('custom_domain')->nullable()->after('is_published');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'subdomain_enabled')) {
                $table->boolean('subdomain_enabled')->default(false)->after('custom_domain');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'seo_settings')) {
                $table->json('seo_settings')->nullable()->after('subdomain_enabled');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'default_language')) {
                $table->string('default_language', 5)->default('en')->after('seo_settings');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'translations')) {
                $table->json('translations')->nullable()->after('default_language');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'page_sections')) {
                $table->json('page_sections')->nullable()->after('translations');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'navbar_config')) {
                $table->json('navbar_config')->nullable()->after('page_sections');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'animations_config')) {
                $table->json('animations_config')->nullable()->after('navbar_config');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'custom_css')) {
                $table->json('custom_css')->nullable()->after('animations_config');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'fonts_config')) {
                $table->json('fonts_config')->nullable()->after('custom_css');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'background_config')) {
                $table->json('background_config')->nullable()->after('fonts_config');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'button_styles')) {
                $table->json('button_styles')->nullable()->after('background_config');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'spacing_config')) {
                $table->json('spacing_config')->nullable()->after('button_styles');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'enable_animations')) {
                $table->boolean('enable_animations')->default(true)->after('spacing_config');
            }
            if (! Schema::hasColumn('doctor_landing_pages', 'page_layout')) {
                $table->string('page_layout', 50)->default('default')->after('enable_animations');
            }

            // Add indexes for columns that now exist
            if (Schema::hasColumn('doctor_landing_pages', 'username') && Schema::hasColumn('doctor_landing_pages', 'is_published')) {
                if (! Schema::hasIndex('doctor_landing_pages', 'doctor_landing_pages_username_is_published_index')) {
                    $table->index(['username', 'is_published']);
                }
            }
            if (Schema::hasColumn('doctor_landing_pages', 'custom_domain')) {
                if (! Schema::hasIndex('doctor_landing_pages', 'doctor_landing_pages_custom_domain_index')) {
                    $table->index('custom_domain');
                }
            }
        });

        // Set default usernames for existing rows that don't have one
        if (Schema::hasColumn('doctor_landing_pages', 'username')) {
            DB::table('doctor_landing_pages')
                ->whereNull('username')
                ->orderBy('id')
                ->each(function ($row) {
                    DB::table('doctor_landing_pages')
                        ->where('id', $row->id)
                        ->update(['username' => 'doctor-'.$row->id]);
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Only drop columns added exclusively by the later page-builder/language migrations.
        // Core columns owned by 2025_07_27_114854 are preserved.
        $columns = [
            'default_language', 'translations',
            'page_sections', 'navbar_config', 'animations_config',
            'custom_css', 'fonts_config', 'background_config',
            'button_styles', 'spacing_config', 'enable_animations', 'page_layout',
        ];

        Schema::table('doctor_landing_pages', function (Blueprint $table) use ($columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn('doctor_landing_pages', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
