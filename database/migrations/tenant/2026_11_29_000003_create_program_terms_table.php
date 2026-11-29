<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An "academic curriculum" course (vs. a flexible "short course" - see
 *  programs.course_type) is organised into a fixed 6 Terms, each with its
 *  own Units -> Modules -> Lessons underneath - one more layer above Unit,
 *  only ever used when course_type is 'academic_curriculum'. A short
 *  course's units keep having a null program_term_id, exactly as before
 *  this migration - nothing about an existing program changes. */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('program_terms')) {
            Schema::create('program_terms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
                $table->string('title');
                $table->unsignedTinyInteger('term_number')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('program_units') && !Schema::hasColumn('program_units', 'program_term_id')) {
            Schema::table('program_units', function (Blueprint $table) {
                $table->foreignId('program_term_id')->nullable()->after('program_id')
                    ->constrained('program_terms')->nullOnDelete();
            });
        }

        if (Schema::hasTable('programs') && !Schema::hasColumn('programs', 'course_type')) {
            Schema::table('programs', function (Blueprint $table) {
                // 'short_course' | 'academic_curriculum' - nullable/no
                // default so an existing program with neither set keeps
                // rendering exactly as a short course does today.
                $table->string('course_type', 30)->nullable()->after('program_category_id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_units') && Schema::hasColumn('program_units', 'program_term_id')) {
            Schema::table('program_units', function (Blueprint $table) {
                $table->dropConstrainedForeignId('program_term_id');
            });
        }
        Schema::dropIfExists('program_terms');

        if (Schema::hasTable('programs') && Schema::hasColumn('programs', 'course_type')) {
            Schema::table('programs', function (Blueprint $table) {
                $table->dropColumn('course_type');
            });
        }
    }
};
