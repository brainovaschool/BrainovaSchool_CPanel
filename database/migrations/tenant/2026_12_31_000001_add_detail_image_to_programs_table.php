<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A second, optional image a program can carry - the existing upload_id/
 * image_url pair is reused on both the course card (listing/category pages)
 * and the public Course Details page; this one is shown on Course Details
 * only, so admins can upload a richer "poster" there without changing what
 * the card looks like everywhere else. Same upload-wins-over-url pattern as
 * the original image (see Program::getDetailImageAttribute()); falls back
 * to the original image until one is actually uploaded.
 */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('programs', 'detail_upload_id')) {
            return;
        }

        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('detail_upload_id')->nullable()->after('image_url')->constrained('uploads')->nullOnDelete();
            $table->string('detail_image_url')->nullable()->after('detail_upload_id')->comment('external detail-page image fallback when no upload');
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('detail_upload_id');
            $table->dropColumn('detail_image_url');
        });
    }
};
