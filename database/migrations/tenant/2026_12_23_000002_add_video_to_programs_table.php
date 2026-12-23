<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Course video for the public Course Details page (shown under Contact Us,
 * right sidebar) - admin pastes a link (YouTube etc.) or uploads a file
 * directly, same either/or pattern as home_videos. Separate from upload_id,
 * which is already the course image.
 */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('programs', 'video_upload_id')) {
            return;
        }

        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('video_upload_id')->nullable()->after('upload_id')->constrained('uploads')->nullOnDelete();
            $table->string('video_url', 500)->nullable()->after('video_upload_id');
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('video_upload_id');
            $table->dropColumn('video_url');
        });
    }
};
