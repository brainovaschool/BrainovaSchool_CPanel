<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A teacher (of that Program) or admin schedules a live class meeting link
 *  + date/time against a whole Program - deliberately NOT reusing the
 *  legacy gmeets table, which is keyed to the old Classes/Section/Subject
 *  structure Program Class exists specifically to avoid. Every student in
 *  Program::students() (the same roster Progress & Report already uses)
 *  gets a SystemNotification the moment one of these is created - see
 *  ProgramLiveClassController::store(). */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('program_live_classes')) {
            Schema::create('program_live_classes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
                $table->string('title')->nullable();
                $table->string('meeting_link', 500);
                $table->dateTime('starts_at');
                // Null for an admin-scheduled one - same "who added this"
                // convention as program_classes.created_by elsewhere.
                $table->foreignId('created_by_staff_id')->nullable()->constrained('staff')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('program_live_classes');
    }
};
