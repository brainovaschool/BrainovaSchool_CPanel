<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lets a teacher release each of the 4 gradable fields (Project/Quiz/
 *  Worksheet/Assignment, i.e. what the UI calls Project/Preview quiz/
 *  Classwork/Homework) to students independently of the lesson's own
 *  review_status - approving a lesson no longer means every gradable item
 *  on it is instantly visible to students. Defaults to true so existing,
 *  already-approved lessons don't go dark for students the moment this
 *  migration runs; a teacher opts a NEW item out going forward, not in.
 *  See ProgramClass::isGradableVisible() and
 *  ProgramClassFileController::toggleVisibility(). Same per-type-column
 *  convention as 2026_11_20_000003_add_file_fields_to_program_classes_table
 *  and 2026_12_17_000002_add_pending_revision_to_program_classes_table. */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_classes')) {
            Schema::table('program_classes', function (Blueprint $table) {
                foreach (['project', 'quiz', 'worksheet', 'assignment'] as $type) {
                    if (!Schema::hasColumn('program_classes', "{$type}_visible")) {
                        $table->boolean("{$type}_visible")->default(true);
                    }
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_classes')) {
            Schema::table('program_classes', function (Blueprint $table) {
                foreach (['project', 'quiz', 'worksheet', 'assignment'] as $type) {
                    if (Schema::hasColumn('program_classes', "{$type}_visible")) {
                        $table->dropColumn("{$type}_visible");
                    }
                }
            });
        }
    }
};
