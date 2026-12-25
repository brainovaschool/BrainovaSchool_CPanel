<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A student submitting work for a gradable Material (see
 *  ProgramClassMaterial::is_gradable, 2026_12_25_000002) can attach
 *  several files/links at once, unlike the single submission_link_url/
 *  submission_storage_key pair the 4 original Project/Quiz/Worksheet/
 *  Assignment types still use unchanged - this is a parallel column used
 *  only for a 'material_{id}'-keyed mark, each entry either
 *  {storage_key, original_filename} or {link_url}. One overall grade
 *  still covers the whole submission (marks/graded_at/graded_by stay as
 *  they are), teachers just see every attached file. */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_marks')) {
            if (!Schema::hasColumn('program_class_marks', 'submission_files')) {
                Schema::table('program_class_marks', function (Blueprint $table) {
                    $table->json('submission_files')->nullable()->after('submission_note');
                });
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_marks')) {
            if (Schema::hasColumn('program_class_marks', 'submission_files')) {
                Schema::table('program_class_marks', function (Blueprint $table) {
                    $table->dropColumn('submission_files');
                });
            }
        }
    }
};
