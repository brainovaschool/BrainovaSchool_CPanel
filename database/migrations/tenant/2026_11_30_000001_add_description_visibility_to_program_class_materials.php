<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lets a Resource carry its own instructions (shown in the preview pane,
 *  even for one with no file/link at all - pure text) and be hidden from
 *  students without deleting it (toggle back on when ready). */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (!Schema::hasColumn('program_class_materials', 'description')) {
                    $table->text('description')->nullable()->after('label');
                }
                if (!Schema::hasColumn('program_class_materials', 'is_visible')) {
                    $table->boolean('is_visible')->default(true)->after('sort_order');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (Schema::hasColumn('program_class_materials', 'is_visible')) {
                    $table->dropColumn('is_visible');
                }
                if (Schema::hasColumn('program_class_materials', 'description')) {
                    $table->dropColumn('description');
                }
            });
        }
    }
};
