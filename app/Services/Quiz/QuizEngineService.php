<?php

namespace App\Services\Quiz;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Owner-agnostic CSV-quiz engine shared by Homework (homework_id) and
 *  Program Class lessons (program_class_id) - the same homework_quiz_questions/
 *  homework_quiz_answers tables, with exactly one of those two columns set
 *  per row. Ported verbatim from the logic that already lived inline in
 *  HomeworkRepository::processQuizCsv()/getQuizAnalytics() and
 *  StudentPanel\HomeworkController::submitInteractiveQuiz() - the existing
 *  Homework code paths are untouched; this is the one place that logic now
 *  also gets reused from. */
class QuizEngineService
{
    public const OWNER_HOMEWORK      = 'homework_id';
    public const OWNER_PROGRAM_CLASS = 'program_class_id';

    public function questionsForOwner(string $ownerColumn, int $ownerId, bool $shuffle = false): Collection
    {
        $query = DB::table('homework_quiz_questions')->where($ownerColumn, $ownerId);

        return $shuffle ? $query->inRandomOrder()->get() : $query->orderBy('id')->get();
    }

    public function hasAnyAttempts(string $ownerColumn, int $ownerId): bool
    {
        if (!Schema::hasTable('homework_quiz_answers')) {
            return false;
        }

        return DB::table('homework_quiz_answers')->where($ownerColumn, $ownerId)->exists();
    }

    /** Deletes this owner's existing question set and imports a new one from
     *  the uploaded CSV - same column order/skip rules as
     *  HomeworkRepository::processQuizCsv(). Refuses (does nothing
     *  destructive) if this owner already has recorded attempts, so a
     *  re-upload can never silently invalidate a student's result.
     *  Columns 9 ("Marks") and 10 ("Tag") are optional and new - an older
     *  CSV without them still imports fine, it just leaves those columns
     *  null. When EVERY imported row has its own mark, `marks_total` is
     *  returned so the caller can set the quiz's total marks to match
     *  instead of the admin having to add them up by hand.
     *  @return array{status:string,message?:string,imported?:int,marks_total?:float} */
    public function replaceQuestions(UploadedFile $file, string $ownerColumn, int $ownerId): array
    {
        if ($this->hasAnyAttempts($ownerColumn, $ownerId)) {
            return [
                'status'  => 'blocked',
                'message' => "This quiz already has student submissions - re-uploading a new question set would invalidate their results. The existing questions were kept; remove the existing submissions first if you really need to replace them.",
            ];
        }

        DB::table('homework_quiz_questions')->where($ownerColumn, $ownerId)->delete();

        $handle = fopen($file->getRealPath(), 'r');
        fgetcsv($handle); // skip the header row

        $imported     = 0;
        $marksSum     = 0.0;
        $allHaveMarks = true;
        $now          = now();

        while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            if (count($row) < 6 || empty(trim($row[0]))) {
                continue;
            }

            $marks        = (isset($row[8]) && trim((string) $row[8]) !== '') ? (float) $row[8] : null;
            $allHaveMarks = $allHaveMarks && $marks !== null;
            $marksSum    += $marks ?? 0;

            DB::table('homework_quiz_questions')->insert([
                $ownerColumn     => $ownerId,
                'question'       => trim($row[0]),
                'option_a'       => trim($row[1] ?? ''),
                'option_b'       => trim($row[2] ?? ''),
                'option_c'       => trim($row[3] ?? ''),
                'option_d'       => trim($row[4] ?? ''),
                'correct_answer' => trim($row[5] ?? ''),
                'hint'           => isset($row[6]) && $row[6] !== '' ? trim($row[6]) : null,
                'explanation'    => isset($row[7]) && $row[7] !== '' ? trim($row[7]) : null,
                'marks'          => $marks,
                'tag'            => isset($row[9]) && trim((string) $row[9]) !== '' ? trim($row[9]) : null,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $imported++;
        }

        fclose($handle);

        $result = ['status' => 'ok', 'imported' => $imported];
        if ($imported > 0 && $allHaveMarks) {
            $result['marks_total'] = round($marksSum, 2);
        }

        return $result;
    }

    /** Grades a submitted attempt against $questions - each correct answer
     *  earns that question's own `marks` value (halved if that question's
     *  hint was used); for a question set with no per-question marks at
     *  all (an older CSV, or any set that never got one), it falls back to
     *  the original rule of splitting maxMarks evenly across every
     *  question, so nothing already graded this way changes. $secondsSpent
     *  is optional ({question_id: seconds}, from the take-quiz page's own
     *  per-question stopwatch) and is only ever recorded for reporting -
     *  it never affects the score. Returns the earned total plus the
     *  per-question answer rows and any skill-mastery events to record -
     *  writing those rows/events to the right tables is left to the
     *  caller, since where they land differs per owner type.
     *  @return array{earned:float, answer_rows:array, skill_events:array} */
    public function grade(Collection $questions, array $answers, array $hintsUsed, float $maxMarks, array $secondsSpent = []): array
    {
        $totalQuestions   = $questions->count();
        $marksPerQuestion = ($totalQuestions > 0 && $maxMarks > 0) ? $maxMarks / $totalQuestions : 1.0;
        $anyExplicitMarks = $questions->contains(fn ($q) => isset($q->marks) && $q->marks !== null);

        $earnedMarks = 0.0;
        $answerRows  = [];
        $skillEvents = [];

        foreach ($questions as $question) {
            $questionId = (int) $question->id;
            $rawAnswer  = $answers[$questionId] ?? $answers[(string) $questionId] ?? null;
            $selected   = is_string($rawAnswer) ? trim($rawAnswer) : '';

            $picked    = strtolower($selected);
            $expected  = strtolower(trim((string) ($question->correct_answer ?? '')));
            $isCorrect = $picked !== '' && $picked === $expected;

            $worth = $anyExplicitMarks
                ? (float) ($question->marks ?? 1)
                : $marksPerQuestion;

            if ($isCorrect) {
                $points = $worth;
                $qKey   = (string) $questionId;
                if (!empty($hintsUsed[$questionId]) || !empty($hintsUsed[$qKey])) {
                    $points *= 0.5;
                }
                $earnedMarks += $points;
            }

            if ($selected !== '' && !empty($question->skill_id)) {
                $skillEvents[] = ['skill_id' => (int) $question->skill_id, 'correct' => $isCorrect];
            }

            $seconds = $secondsSpent[$questionId] ?? $secondsSpent[(string) $questionId] ?? null;

            $answerRows[] = [
                'question_id'     => $questionId,
                'selected_answer' => $selected !== '' ? $selected : null,
                'is_correct'      => $isCorrect ? 1 : 0,
                'seconds_spent'   => is_numeric($seconds) ? (int) $seconds : null,
            ];
        }

        return [
            'earned'       => round($earnedMarks, 2),
            'answer_rows'  => $answerRows,
            'skill_events' => $skillEvents,
        ];
    }

    /** Chunked insert of this attempt's per-question answers into
     *  homework_quiz_answers, tagged with whichever owner column applies. */
    public function recordAnswers(string $ownerColumn, int $ownerId, int $studentId, array $answerRows): void
    {
        if (!Schema::hasTable('homework_quiz_answers') || $answerRows === []) {
            return;
        }

        $hasSeconds = Schema::hasColumn('homework_quiz_answers', 'seconds_spent');
        $now        = now();
        $rows       = array_map(function (array $row) use ($ownerColumn, $ownerId, $studentId, $now, $hasSeconds) {
            $insert = [
                $ownerColumn      => $ownerId,
                'student_id'      => $studentId,
                'question_id'     => $row['question_id'],
                'selected_answer' => $row['selected_answer'],
                'is_correct'      => $row['is_correct'],
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            if ($hasSeconds) {
                $insert['seconds_spent'] = $row['seconds_spent'] ?? null;
            }

            return $insert;
        }, $answerRows);

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('homework_quiz_answers')->insert($chunk);
        }
    }

    /** Rebuilds a CSV in exactly the shape replaceQuestions() expects back
     *  (same header as public/Quiz_Template.csv) from this owner's current
     *  question rows - so a teacher/admin can download what's actually
     *  live, edit it, and re-upload it, the same Download affordance every
     *  other resource already has. There's no original uploaded file kept
     *  anywhere (replaceQuestions() parses and discards it), so this is
     *  generated fresh each time rather than stored. */
    public function exportQuestionsCsv(string $ownerColumn, int $ownerId): string
    {
        $questions = $this->questionsForOwner($ownerColumn, $ownerId);

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Question', 'Option A', 'Option B', 'Option C', 'Option D', 'Correct Answer', 'Hint', 'Explanation', 'Marks', 'Tag']);
        foreach ($questions as $q) {
            fputcsv($handle, [
                $q->question,
                $q->option_a,
                $q->option_b,
                $q->option_c,
                $q->option_d,
                $q->correct_answer,
                $q->hint,
                $q->explanation,
                $q->marks,
                $q->tag,
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /** The same analytics shape HomeworkRepository::getQuizAnalytics()
     *  already returns (submission count/avg score/histogram/per-question
     *  accuracy), minus the 'homework' key - the caller fills that in with
     *  its own owner object. $submissions: a Collection of rows (object or
     *  array) each exposing student_id/marks/student_name - where those
     *  come from differs per owner (homework_students vs program_class_marks). */
    public function questionStats(string $ownerColumn, int $ownerId, Collection $submissions, float $maxMarks): array
    {
        $submittedCount = $submissions->count();
        $marksValues    = $submissions->pluck('marks')
            ->filter(fn ($m) => $m !== null && $m !== '' && is_numeric($m))
            ->map(fn ($m) => (float) $m);

        $avgScore = $marksValues->isNotEmpty() ? round($marksValues->avg(), 2) : null;
        $avgPct   = ($maxMarks > 0 && $marksValues->isNotEmpty())
            ? round(($marksValues->avg() / $maxMarks) * 100, 1)
            : null;

        $studentScores = $submissions->map(function ($row) use ($maxMarks) {
            $row = (object) $row;
            $m   = isset($row->marks) && is_numeric($row->marks) ? (float) $row->marks : null;
            $pct = ($maxMarks > 0 && $m !== null) ? round(($m / $maxMarks) * 100, 1) : null;

            return [
                'student_id'   => (int) $row->student_id,
                'student_name' => $row->student_name ?: ('#' . $row->student_id),
                'marks'        => $m,
                'pct'          => $pct,
            ];
        })->values()->all();

        $histogramLabels = [];
        $histogramData   = [];
        if ($maxMarks > 0 && $marksValues->isNotEmpty()) {
            $bins = array_fill(0, 10, 0);
            foreach ($marksValues as $mv) {
                $p   = ($mv / $maxMarks) * 100;
                $idx = max(0, min(9, (int) floor($p / 10)));
                $bins[$idx]++;
            }
            for ($b = 0; $b < 10; $b++) {
                $histogramLabels[] = ($b * 10) . '–' . (($b + 1) * 10) . '%';
                $histogramData[]   = $bins[$b];
            }
        }

        $questions = DB::table('homework_quiz_questions')->where($ownerColumn, $ownerId)->orderBy('id')->get();

        $allAnswers = collect();
        if (Schema::hasTable('homework_quiz_answers')) {
            $allAnswers = DB::table('homework_quiz_answers')->where($ownerColumn, $ownerId)->get()->groupBy('question_id');
        }

        $result = [];
        foreach ($questions as $q) {
            $qAnswers = $allAnswers->get($q->id, collect());

            $attempts     = $qAnswers->count();
            $correctCount = $qAnswers->where('is_correct', 1)->count();
            $accuracyPct  = $attempts > 0 ? round(($correctCount / $attempts) * 100) : 0;

            $optionCounts = [
                'a'       => $qAnswers->where('selected_answer', $q->option_a)->count(),
                'b'       => $qAnswers->where('selected_answer', $q->option_b)->count(),
                'c'       => $qAnswers->where('selected_answer', $q->option_c)->count(),
                'd'       => $qAnswers->where('selected_answer', $q->option_d)->count(),
                'skipped' => max(0, $submittedCount - $attempts),
            ];

            $timedAnswers    = $qAnswers->pluck('seconds_spent')->filter(fn ($s) => $s !== null && is_numeric($s));
            $avgSecondsSpent = $timedAnswers->isNotEmpty() ? (int) round($timedAnswers->avg()) : null;

            $result[] = [
                'id'               => $q->id,
                'question'         => $q->question,
                'option_a'         => $q->option_a,
                'option_b'         => $q->option_b,
                'option_c'         => $q->option_c,
                'option_d'         => $q->option_d,
                'correct_answer'   => $q->correct_answer,
                'hint'             => $q->hint,
                'marks'            => isset($q->marks) && $q->marks !== null ? (float) $q->marks : null,
                'tag'              => $q->tag ?? null,
                'total_attempts'   => $attempts,
                'correct_count'    => $correctCount,
                'accuracy_pct'     => $accuracyPct,
                'option_counts'    => $optionCounts,
                'avg_seconds_spent' => $avgSecondsSpent,
            ];
        }

        $totalQuestions = count($result);
        $avgAccuracy    = $totalQuestions > 0
            ? round(array_sum(array_column($result, 'accuracy_pct')) / $totalQuestions)
            : 0;

        return [
            'questions'              => $result,
            'submitted_students'     => $submittedCount,
            'max_marks'              => $maxMarks,
            'avg_score'              => $avgScore,
            'avg_score_pct'          => $avgPct,
            'student_scores'         => $studentScores,
            'histogram_labels'       => $histogramLabels,
            'histogram_data'         => $histogramData,
            'avg_question_accuracy'  => $avgAccuracy,
        ];
    }
}
