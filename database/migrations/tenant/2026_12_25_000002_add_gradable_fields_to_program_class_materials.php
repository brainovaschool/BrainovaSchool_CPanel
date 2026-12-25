<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lets a teacher turn ANY resource (Classwork, Homework, an "activity" -
 *  whatever they've already uploaded as a Material) into something
 *  students submit work for and get graded on, instead of grading being
 *  limited to the 4 fixed Project/Quiz/Worksheet/Assignment slots - see
 *  ProgramClass::gradableItems(), which folds a gradable Material in
 *  alongside those 4 using the same ProgramClassMark table, keyed
 *  'material_{id}' rather than one of the 4 fixed type strings. */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                if (!Schema::hasColumn('program_class_materials', 'is_gradable')) {
                    $table->boolean('is_gradable')->default(false)->after('allow_download_staff');
                }
                if (!Schema::hasColumn('program_class_materials', 'max_marks')) {
                    $table->decimal('max_marks', 6, 2)->nullable()->after('is_gradable');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_class_materials')) {
            Schema::table('program_class_materials', function (Blueprint $table) {
                foreach (['is_gradable', 'max_marks'] as $column) {
                    if (Schema::hasColumn('program_class_materials', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
