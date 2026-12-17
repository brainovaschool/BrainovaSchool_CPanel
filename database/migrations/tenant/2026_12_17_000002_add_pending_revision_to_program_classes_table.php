<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Same pending-revision idea as program_class_materials (see
 *  2026_12_17_000001), extended to Project/Quiz/Worksheet/Assignment -
 *  each of those four is a flat group of columns directly on ProgramClass
 *  rather than its own row, so this adds a matching "pending_" group per
 *  type instead of a shared table, the same "repeat the same shape per
 *  type" convention 2026_11_20_000003_add_file_fields_to_program_classes_table
 *  already uses for {type}_storage_key/{type}_original_filename. A replacement
 *  uploaded/pasted here sits in pending_{type}_* until approved, never
 *  touching the live {type}_storage_key/{type}_link_url/{type}_description -
 *  see ProgramClass::hasPendingRevision(). */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_classes')) {
            Schema::table('program_classes', function (Blueprint $table) {
                foreach (['project', 'quiz', 'worksheet', 'assignment'] as $type) {
                    if (!Schema::hasColumn('program_classes', "pending_{$type}_storage_key")) {
                        $table->string("pending_{$type}_storage_key", 500)->nullable();
                        $table->string("pending_{$type}_original_filename")->nullable();
                        $table->string("pending_{$type}_link_url", 500)->nullable();
                        $table->text("pending_{$type}_description")->nullable();
                        // submitted | coordinator_reviewed - null means no revision pending.
                        $table->string("pending_{$type}_status", 20)->nullable();
                        $table->foreignId("pending_{$type}_submitted_by")->nullable()->constrained('staff')->nullOnDelete();
                        $table->timestamp("pending_{$type}_submitted_at")->nullable();
                        $table->foreignId("pending_{$type}_coordinator_id")->nullable()->constrained('staff')->nullOnDelete();
                        $table->timestamp("pending_{$type}_coordinator_reviewed_at")->nullable();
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
                    if (Schema::hasColumn('program_classes', "pending_{$type}_coordinator_id")) {
                        $table->dropConstrainedForeignId("pending_{$type}_coordinator_id");
                    }
                    if (Schema::hasColumn('program_classes', "pending_{$type}_submitted_by")) {
                        $table->dropConstrainedForeignId("pending_{$type}_submitted_by");
                    }
                    foreach (['pending_' . $type . '_coordinator_reviewed_at', 'pending_' . $type . '_submitted_at', 'pending_' . $type . '_status', 'pending_' . $type . '_description', 'pending_' . $type . '_link_url', 'pending_' . $type . '_original_filename', 'pending_' . $type . '_storage_key'] as $col) {
                        if (Schema::hasColumn('program_classes', $col)) {
                            $table->dropColumn($col);
                        }
                    }
                }
            });
        }
    }
};
