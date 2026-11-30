<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A third, independent switch alongside is_visible/visible_to_staff: a
 *  resource can be previewable by everyone it's visible to, while its
 *  "Download" link is only shown (and only served) when this is true -
 *  e.g. Classwork answers a teacher wants reviewable but not saveable. */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (!Schema::hasColumn('program_class_materials', 'allow_download')) {
                    $table->boolean('allow_download')->default(true)->after('visible_to_staff');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (Schema::hasColumn('program_class_materials', 'allow_download')) {
                    $table->dropColumn('allow_download');
                }
            });
        }
    }
};
