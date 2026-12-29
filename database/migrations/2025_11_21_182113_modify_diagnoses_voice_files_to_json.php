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
        Schema::table('diagnoses', function (Blueprint $table) {
            if (!Schema::hasColumn('diagnoses', 'voice_files')) {
                $table->json('voice_files')->nullable()->after('voice_file_path');
            }
            if (!Schema::hasColumn('diagnoses', 'voice_transcripts')) {
                $table->json('voice_transcripts')->nullable()->after('voice_transcript');
            }
        });

        // Migrate existing data without turning NULL into [""]
        if (Schema::hasColumn('diagnoses', 'voice_file_path') && Schema::hasColumn('diagnoses', 'voice_transcript')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('
                    UPDATE diagnoses
                    SET voice_files = CASE WHEN voice_file_path IS NOT NULL THEN JSON_ARRAY(voice_file_path) ELSE NULL END,
                        voice_transcripts = CASE WHEN voice_transcript IS NOT NULL THEN JSON_ARRAY(voice_transcript) ELSE NULL END
                    WHERE voice_file_path IS NOT NULL OR voice_transcript IS NOT NULL
                ');
            } else {
                DB::table('diagnoses')
                    ->whereNotNull('voice_file_path')
                    ->orWhereNotNull('voice_transcript')
                    ->orderBy('id')
                    ->each(function ($row) {
                        DB::table('diagnoses')->where('id', $row->id)->update([
                            'voice_files' => $row->voice_file_path !== null ? json_encode([$row->voice_file_path]) : null,
                            'voice_transcripts' => $row->voice_transcript !== null ? json_encode([$row->voice_transcript]) : null,
                        ]);
                    });
            }

            Schema::table('diagnoses', function (Blueprint $table) {
                $table->dropColumn(['voice_file_path', 'voice_transcript']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('diagnoses', function (Blueprint $table) {
            if (!Schema::hasColumn('diagnoses', 'voice_transcript')) {
                $table->text('voice_transcript')->nullable()->after('diagnosis_text');
            }
            if (!Schema::hasColumn('diagnoses', 'voice_file_path')) {
                $table->string('voice_file_path')->nullable()->after('voice_transcript');
            }
        });

        if (Schema::hasColumn('diagnoses', 'voice_files') && Schema::hasColumn('diagnoses', 'voice_transcripts')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('
                    UPDATE diagnoses
                    SET voice_file_path = JSON_UNQUOTE(JSON_EXTRACT(voice_files, "$[0]")),
                        voice_transcript = JSON_UNQUOTE(JSON_EXTRACT(voice_transcripts, "$[0]"))
                    WHERE JSON_LENGTH(voice_files) > 0 OR JSON_LENGTH(voice_transcripts) > 0
                ');
            } else {
                DB::table('diagnoses')
                    ->whereNotNull('voice_files')
                    ->orWhereNotNull('voice_transcripts')
                    ->orderBy('id')
                    ->each(function ($row) {
                        $files = is_string($row->voice_files) ? json_decode($row->voice_files, true) : null;
                        $transcripts = is_string($row->voice_transcripts) ? json_decode($row->voice_transcripts, true) : null;
                        DB::table('diagnoses')->where('id', $row->id)->update([
                            'voice_file_path' => is_array($files) && count($files) > 0 ? $files[0] : null,
                            'voice_transcript' => is_array($transcripts) && count($transcripts) > 0 ? $transcripts[0] : null,
                        ]);
                    });
            }

            Schema::table('diagnoses', function (Blueprint $table) {
                $table->dropColumn(['voice_files', 'voice_transcripts']);
            });
        }
    }
};
