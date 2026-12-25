<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Splits the single "Download" switch (2026_11_30_000003) into two
 *  independent ones: `allow_download` now means "for students" only (its
 *  original meaning on Course Details, unchanged), and this new column
 *  governs the same Download link/button for staff (a non-admin teacher/
 *  coordinator viewing Course Details) instead - see
 *  ProgramClassMaterialController::download() and visibilityColumn().
 *  Backfilled from each row's existing allow_download value so no one who
 *  could already download something loses that access the moment this
 *  runs - they only become independent going forward. */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_materials')) {
            if (!Schema::hasColumn('program_class_materials', 'allow_download_staff')) {
                Schema::table('program_class_materials', function (Blueprint $table) {
                    $table->boolean('allow_download_staff')->default(true)->after('allow_download');
                });
                \DB::table('program_class_materials')->update(['allow_download_staff' => \DB::raw('allow_download')]);
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (Schema::hasColumn('program_class_materials', 'allow_download_staff')) {
                    $table->dropColumn('allow_download_staff');
                }
            });
        }
    }
};
