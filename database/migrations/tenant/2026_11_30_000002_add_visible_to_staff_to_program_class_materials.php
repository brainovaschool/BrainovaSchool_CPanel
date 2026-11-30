<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Splits "visible" into two independent audiences: is_visible (kept,
 *  means "visible to students") and this new visible_to_staff ("visible to
 *  teacher & coordinator"). A resource like Teacher Notes can now be
 *  visible_to_staff = true, is_visible = false - staff see it, students
 *  never do - instead of the one on/off switch hiding it from everyone. */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (!Schema::hasColumn('program_class_materials', 'visible_to_staff')) {
                    $table->boolean('visible_to_staff')->default(true)->after('is_visible');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (Schema::hasColumn('program_class_materials', 'visible_to_staff')) {
                    $table->dropColumn('visible_to_staff');
                }
            });
        }
    }
};
