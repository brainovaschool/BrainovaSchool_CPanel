<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A Resource could only ever belong to one Lesson - no way to attach a
 *  Module-level file (e.g. "Module 1.4 test") or a Unit-level one (e.g.
 *  "Unit 1 test"/"Final assessment") except by dumping it onto whichever
 *  lesson happened to be open at the time. Adds program_module_id and
 *  program_unit_id as two more, independent, nullable owners alongside the
 *  existing program_class_id - exactly one of the three is ever set on a
 *  given row (enforced in code, not a DB constraint, same as how this app
 *  already treats every other "one of several possible owners" column). */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_materials')) {
            // program_class_id was NOT NULL - doctrine/dbal isn't installed,
            // so Schema::table()->change() isn't available; a nullable FK
            // column still enforces referential integrity for whichever
            // rows DO set it, it just stops requiring every row to.
            DB::statement('ALTER TABLE program_class_materials MODIFY program_class_id BIGINT UNSIGNED NULL');

            Schema::table('program_class_materials', function (Blueprint $table) {
                if (!Schema::hasColumn('program_class_materials', 'program_module_id')) {
                    $table->foreignId('program_module_id')->nullable()->after('program_class_id')
                        ->constrained('program_modules')->nullOnDelete();
                }
                if (!Schema::hasColumn('program_class_materials', 'program_unit_id')) {
                    $table->foreignId('program_unit_id')->nullable()->after('program_module_id')
                        ->constrained('program_units')->nullOnDelete();
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (Schema::hasColumn('program_class_materials', 'program_unit_id')) {
                    $table->dropConstrainedForeignId('program_unit_id');
                }
                if (Schema::hasColumn('program_class_materials', 'program_module_id')) {
                    $table->dropConstrainedForeignId('program_module_id');
                }
            });
            DB::statement('DELETE FROM program_class_materials WHERE program_class_id IS NULL');
            DB::statement('ALTER TABLE program_class_materials MODIFY program_class_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
