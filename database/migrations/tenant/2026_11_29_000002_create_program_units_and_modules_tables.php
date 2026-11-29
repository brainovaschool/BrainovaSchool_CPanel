<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Program Class's own Unit -> Module grouping above its lessons - the same
 *  shape as Class Content's class_content_units/modules (title/description/
 *  sort_order, no review workflow of its own), but scoped to a Program
 *  directly instead of session/classes/section/subject, since avoiding that
 *  heavier link is the whole point of Program Class. Both new FKs are
 *  nullable so every lesson/program that predates this keeps rendering
 *  exactly as it does today, flat, until someone opts in. */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('program_units')) {
            Schema::create('program_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->text('objectives')->nullable();
                $table->json('outcomes')->nullable();
                $table->json('keywords')->nullable();
                $table->string('end_of_unit_project_title')->nullable();
                $table->text('end_of_unit_project_description')->nullable();
                $table->string('end_of_unit_project_link_url', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('program_modules')) {
            Schema::create('program_modules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_unit_id')->constrained('program_units')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('program_classes') && !Schema::hasColumn('program_classes', 'program_module_id')) {
            Schema::table('program_classes', function (Blueprint $table) {
                $table->foreignId('program_module_id')->nullable()->after('program_id')
                    ->constrained('program_modules')->nullOnDelete();
            });
        }

        if (Schema::hasTable('programs')) {
            Schema::table('programs', function (Blueprint $table) {
                if (!Schema::hasColumn('programs', 'course_objectives')) {
                    $table->text('course_objectives')->nullable()->after('overview');
                }
                if (!Schema::hasColumn('programs', 'course_learning_outcomes')) {
                    $table->json('course_learning_outcomes')->nullable()->after('course_objectives');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_classes') && Schema::hasColumn('program_classes', 'program_module_id')) {
            Schema::table('program_classes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('program_module_id');
            });
        }
        Schema::dropIfExists('program_modules');
        Schema::dropIfExists('program_units');

        if (Schema::hasTable('programs')) {
            Schema::table('programs', function (Blueprint $table) {
                if (Schema::hasColumn('programs', 'course_learning_outcomes')) {
                    $table->dropColumn('course_learning_outcomes');
                }
                if (Schema::hasColumn('programs', 'course_objectives')) {
                    $table->dropColumn('course_objectives');
                }
            });
        }
    }
};
