<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 09 Program CSV Import Brief, section 3 - the four columns marked
 *  "NEVER" public: complexity_factor, level_factor, teacher_pay_total,
 *  break_even_students. The brief allows storing these "in separate
 *  columns or a separate table that no public query selects" - a whole
 *  separate table is the stronger guarantee: every public controller
 *  (FrontendController, the Homeschooling/CoreAcademics/BeyondAcademics/
 *  BeyondScreens Overview controllers) loads Program without eager-
 *  loading this relation, so these values can never end up in a public
 *  Program::toArray()/toJson() the way a same-table column could if a
 *  future public view ever did `{{ $course }}` or similar. Nothing here
 *  is read by the public site; see Program::internalCost(). */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('program_internal_costs')) {
            Schema::create('program_internal_costs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->unique()->constrained('programs')->cascadeOnDelete();
                $table->decimal('complexity_factor', 8, 2)->nullable();
                $table->decimal('level_factor', 8, 2)->nullable();
                $table->decimal('teacher_pay_total', 10, 2)->nullable();
                $table->unsignedInteger('break_even_students')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('program_internal_costs');
    }
};
