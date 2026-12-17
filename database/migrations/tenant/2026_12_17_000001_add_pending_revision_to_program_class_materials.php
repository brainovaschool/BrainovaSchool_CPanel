<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lets a teacher upload a replacement file/link for a Resource without
 *  touching what's live - the replacement sits in these pending_* columns
 *  (Coordinator review, if the program has one, then Admin approval -
 *  same "Admin can always decide, Coordinator is an optional first step"
 *  rule as ProgramClass's own review_status) until it's approved, at which
 *  point it overwrites storage_key/original_filename/url/description and
 *  pending_* is cleared back to null - there is no permanent "revised"
 *  flag, since the Mod label is only ever shown while a revision is
 *  pending (see ProgramClassMaterial::hasPendingRevision()). */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (!Schema::hasColumn('program_class_materials', 'pending_storage_key')) {
                    $table->string('pending_storage_key', 500)->nullable()->after('allow_download');
                    $table->string('pending_original_filename')->nullable()->after('pending_storage_key');
                    $table->string('pending_url', 500)->nullable()->after('pending_original_filename');
                    $table->text('pending_description')->nullable()->after('pending_url');
                    // submitted | coordinator_reviewed - null means no revision pending.
                    $table->string('pending_status', 20)->nullable()->after('pending_description');
                    $table->foreignId('pending_submitted_by')->nullable()->constrained('staff')->nullOnDelete()->after('pending_status');
                    $table->timestamp('pending_submitted_at')->nullable()->after('pending_submitted_by');
                    $table->foreignId('pending_coordinator_id')->nullable()->constrained('staff')->nullOnDelete()->after('pending_submitted_at');
                    $table->timestamp('pending_coordinator_reviewed_at')->nullable()->after('pending_coordinator_id');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (Schema::hasColumn('program_class_materials', 'pending_coordinator_id')) {
                    $table->dropConstrainedForeignId('pending_coordinator_id');
                }
                if (Schema::hasColumn('program_class_materials', 'pending_submitted_by')) {
                    $table->dropConstrainedForeignId('pending_submitted_by');
                }
                foreach (['pending_coordinator_reviewed_at', 'pending_submitted_at', 'pending_status', 'pending_description', 'pending_url', 'pending_original_filename', 'pending_storage_key'] as $col) {
                    if (Schema::hasColumn('program_class_materials', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
