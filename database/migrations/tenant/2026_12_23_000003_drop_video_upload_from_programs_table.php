<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Course video turned out link-only (YouTube etc.) - no file upload, to
 * keep the database light. Drops the upload column the previous migration
 * added; video_url (also added there) stays.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('programs', 'video_upload_id')) {
            return;
        }

        Schema::table('programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('video_upload_id');
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('video_upload_id')->nullable()->after('upload_id')->constrained('uploads')->nullOnDelete();
        });
    }
};
