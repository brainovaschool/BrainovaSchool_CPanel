<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lets a quiz CSV give each question its own mark weight (instead of the
 *  total always being split evenly) and an optional tag (e.g. "Strengthen"),
 *  and lets the take-quiz page report how long a student spent on each
 *  question - see QuizEngineService. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('homework_quiz_questions')) {
            Schema::table('homework_quiz_questions', function (Blueprint $table) {
                if (!Schema::hasColumn('homework_quiz_questions', 'marks')) {
                    $table->decimal('marks', 6, 2)->nullable()->after('correct_answer');
                }
                if (!Schema::hasColumn('homework_quiz_questions', 'tag')) {
                    $table->string('tag', 50)->nullable()->after('explanation');
                }
            });
        }

        if (Schema::hasTable('homework_quiz_answers')) {
            Schema::table('homework_quiz_answers', function (Blueprint $table) {
                if (!Schema::hasColumn('homework_quiz_answers', 'seconds_spent')) {
                    $table->unsignedInteger('seconds_spent')->nullable()->after('is_correct');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('homework_quiz_questions')) {
            Schema::table('homework_quiz_questions', function (Blueprint $table) {
                if (Schema::hasColumn('homework_quiz_questions', 'marks')) {
                    $table->dropColumn('marks');
                }
                if (Schema::hasColumn('homework_quiz_questions', 'tag')) {
                    $table->dropColumn('tag');
                }
            });
        }

        if (Schema::hasTable('homework_quiz_answers')) {
            Schema::table('homework_quiz_answers', function (Blueprint $table) {
                if (Schema::hasColumn('homework_quiz_answers', 'seconds_spent')) {
                    $table->dropColumn('seconds_spent');
                }
            });
        }
    }
};
