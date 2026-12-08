<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 09 Program CSV Import Brief, section 3. Four more admin-use duration/
 *  price inputs that have nowhere to live yet - weeks, total_classes and
 *  class_minutes (feed classes_per_week, which already exists) and
 *  price_amount (the numeric price the Course Designer calculates; the
 *  existing "price" column stays the plain display text, e.g. "PKR
 *  17,000"). None of these four are rendered on any public page today
 *  (same as skill_level/class_days/class_time already weren't), but they
 *  are "Admin" tier, not the "NEVER" tier - see program_internal_costs in
 *  the sibling migration for the four fields that must never even share a
 *  table with anything a public query selects. */
return new class extends Migration
{
    public function up()
    {
        Schema::table('programs', function (Blueprint $table) {
            if (!Schema::hasColumn('programs', 'weeks')) {
                $table->unsignedSmallInteger('weeks')->nullable()->after('duration');
            }
            if (!Schema::hasColumn('programs', 'total_classes')) {
                $table->unsignedSmallInteger('total_classes')->nullable()->after('weeks');
            }
            if (!Schema::hasColumn('programs', 'class_minutes')) {
                $table->unsignedSmallInteger('class_minutes')->nullable()->after('total_classes');
            }
            if (!Schema::hasColumn('programs', 'price_amount')) {
                $table->decimal('price_amount', 10, 2)->nullable()->after('price')
                    ->comment('numeric price from the Course Designer - admin use only, never shown publicly; "price" is the public display text');
            }
        });
    }

    public function down()
    {
        Schema::table('programs', function (Blueprint $table) {
            foreach (['weeks', 'total_classes', 'class_minutes', 'price_amount'] as $col) {
                if (Schema::hasColumn('programs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
