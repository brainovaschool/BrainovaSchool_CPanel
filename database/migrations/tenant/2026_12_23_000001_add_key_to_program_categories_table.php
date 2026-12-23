<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** `name` is the admin-editable display label (renaming it, e.g.
 *  "Academics Boost" -> "Academic Booster" for branding, also moves
 *  `slug` - see ProgramCategoryRepository::uniqueSlug()). Every one of
 *  teachesInCategory()/the 4 category OverviewControllers/
 *  ProgramClassRepository::courseDetailsUrl()/CourseCategoryRepository
 *  used to match on that same editable `name`, so renaming one of the 4
 *  fixed categories silently broke its teacher sidebar visibility, its
 *  Course Details access (hard 403), and its student-facing pages -
 *  exactly what happened when "Academics Boost" became "Academic
 *  Booster" and "Homeschooling" became "Online / Homeschooling". This
 *  column is a second, internal identifier nothing in the admin UI ever
 *  writes to, so the 4 fixed categories keep working no matter what
 *  they're displayed as. Backfilled in MigrationRunnerController::run()
 *  (data fix, re-runnable), not here, so a future rename can be covered
 *  by the same idempotent block instead of a brand new migration. */
return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('program_categories') && !Schema::hasColumn('program_categories', 'key')) {
            Schema::table('program_categories', function (Blueprint $table) {
                $table->string('key', 30)->nullable()->after('slug');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('program_categories') && Schema::hasColumn('program_categories', 'key')) {
            Schema::table('program_categories', function (Blueprint $table) {
                $table->dropColumn('key');
            });
        }
    }
};
