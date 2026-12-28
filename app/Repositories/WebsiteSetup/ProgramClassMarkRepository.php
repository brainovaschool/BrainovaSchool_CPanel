<?php

namespace App\Repositories\WebsiteSetup;

use App\Models\StudentInfo\Student;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramClass;
use App\Models\WebsiteSetup\ProgramClassMark;
use App\Services\B2Storage;
use App\Traits\ReturnFormatTrait;

/** Marks for a single lesson's gradable items (Quiz/Project/Worksheet/
 *  Assignment), one row per student per item - what the teacher-facing
 *  grading screen reads and writes, and what Progress & Report reads
 *  back out per program. Also where a student's own submission (a link
 *  or an uploaded file) for that same item lives - see submitForStudent(). */
class ProgramClassMarkRepository
{
    use ReturnFormatTrait;

    private B2Storage $storage;

    public function __construct(B2Storage $storage)
    {
        $this->storage = $storage;
    }

    /** Upserts one ProgramClassMark per (lesson, gradable item) posted for
     *  THIS one student - the Grade page's own save, scoped by student
     *  rather than by lesson, since that's how the page itself is now
     *  filtered. A blank input clears that mark back to ungraded (null)
     *  rather than leaving a stale value behind. $input is keyed
     *  program_class_id => assessment_type => raw value, exactly how the
     *  Grade page names its "marks[...][...]" inputs. Re-derives each
     *  lesson's real gradable items rather than trusting posted keys, so
     *  a stray/tampered key can't create a mark for something that was
     *  never actually gradable. */
    public function saveForStudent(Program $program, Student $student, $request, ?int $gradedByStaffId): array
    {
        $input = (array) $request->input('marks', []);

        $classes = $program->programClasses()->whereIn('id', array_keys($input))->with('materials')->get();

        $newlyGraded = 0;

        foreach ($classes as $class) {
            $validTypes  = array_keys($class->gradableItems());
            $postedTypes = (array) ($input[$class->id] ?? []);

            foreach ($postedTypes as $type => $raw) {
                if (!in_array($type, $validTypes, true)) {
                    continue;
                }

                $value = ($raw === null || $raw === '') ? null : (float) $raw;

                $mark = ProgramClassMark::updateOrCreate(
                    [
                        'program_class_id' => $class->id,
                        'assessment_type'  => $type,
                        'student_id'       => $student->id,
                    ],
                    [
                        'marks'     => $value,
                        'graded_by' => $gradedByStaffId,
                        'graded_at' => $value === null ? null : now(),
                    ]
                );

                if ($value !== null && $mark->wasChanged('marks')) {
                    $newlyGraded++;
                }
            }
        }

        if ($newlyGraded > 0) {
            $this->notifyGraded($program, $student, $newlyGraded);
        }

        return $this->responseWithSuccess('Marks saved.', []);
    }

    /** One notification per save, not per item - a teacher grading a
     *  whole lesson's worth of work in one go shouldn't spam the student
     *  with a dozen separate bell entries. Uses PortalNotifier/
     *  SystemNotification, same as notifySubmission() above. */
    private function notifyGraded(Program $program, Student $student, int $count): void
    {
        if (!$student->user_id) {
            return;
        }

        $title   = 'Graded: ' . $program->title;
        $message = $count === 1
            ? 'Your teacher graded 1 item in ' . $program->title . '.'
            : 'Your teacher graded ' . $count . ' items in ' . $program->title . '.';
        $url     = app(\App\Repositories\StudentPanel\CourseCategoryRepository::class)->progressReportUrl($program);

        \App\Services\Portal\PortalNotifier::send($student->user_id, $title, $message, $url);
    }

    /** Everything Progress & Report shows for one program: a lesson-wise
     *  breakdown (how many of its gradable items are graded, and the
     *  class average for them) and a student-wise breakdown (each
     *  student's overall percentage across every graded item). Percentage
     *  figures only count items that have a max marks set - an item left
     *  without one still records raw marks but can't be turned into a
     *  percentage. */
    public function progressForProgram(Program $program): array
    {
        $students = $program->students()->orderBy('first_name')->get();
        $classes  = $program->programClasses()->with('marks', 'materials')->orderBy('sort_order')->get();

        // A plain array, not a Collection - the loop below does nested
        // increments like $studentTotals[$id]['graded']++, which throws
        // "Indirect modification of overloaded element" against a
        // Collection (its ArrayAccess returns values by copy, not
        // reference) the moment there's an actual graded mark to count.
        // Never surfaced before this exact program had any real marks.
        $studentTotals = $students->mapWithKeys(fn ($s) => [$s->id => ['obtained' => 0.0, 'possible' => 0.0, 'graded' => 0]])->all();

        $lessonRows  = [];
        $totalGraded = 0;
        $totalSlots  = 0;
        $pendingSubmissions = [];
        $recentActivity     = [];

        foreach ($classes as $class) {
            $items = $class->gradableItems();
            if (empty($items)) {
                continue;
            }

            $lessonObtained = 0.0;
            $lessonPossible = 0.0;
            $lessonGraded   = 0;
            $lessonPending  = 0;
            $lessonSlots    = count($items) * $students->count();

            foreach ($items as $type => $item) {
                foreach ($students as $student) {
                    $mark = $class->marks->first(fn ($m) => (int) $m->student_id === $student->id && $m->assessment_type === $type);
                    if (!$mark || $mark->marks === null) {
                        if ($mark && $mark->isSubmitted()) {
                            $lessonPending++;
                            $pendingSubmissions[] = [
                                'student'   => $student,
                                'class'     => $class,
                                'itemTitle' => $item['title'],
                                'mark'      => $mark,
                            ];
                            $recentActivity[] = [
                                'type'      => 'submitted',
                                'at'        => $mark->submitted_at,
                                'student'   => $student,
                                'class'     => $class,
                                'itemTitle' => $item['title'],
                                'mark'      => $mark,
                            ];
                        }
                        continue;
                    }

                    $lessonGraded++;
                    $totalGraded++;
                    $studentTotals[$student->id]['graded']++;

                    if ($mark->graded_at) {
                        $recentActivity[] = [
                            'type'      => 'graded',
                            'at'        => $mark->graded_at,
                            'student'   => $student,
                            'class'     => $class,
                            'itemTitle' => $item['title'],
                            'marks'     => $mark->marks,
                            'maxMarks'  => $item['max_marks'],
                        ];
                    }

                    if ($item['max_marks']) {
                        $lessonObtained += $mark->marks;
                        $lessonPossible += $item['max_marks'];
                        $studentTotals[$student->id]['obtained'] += $mark->marks;
                        $studentTotals[$student->id]['possible'] += $item['max_marks'];
                    }
                }
            }

            $totalSlots += $lessonSlots;

            $lessonStatus = 'not_started';
            if ($lessonSlots > 0) {
                if ($lessonGraded === $lessonSlots) {
                    $lessonStatus = 'completed';
                } elseif ($lessonGraded > 0 || $lessonPending > 0) {
                    $lessonStatus = 'in_progress';
                }
            }

            $lessonRows[] = [
                'class'   => $class,
                'items'   => $items,
                'graded'  => $lessonGraded,
                'total'   => $lessonSlots,
                'avgPct'  => $lessonPossible > 0 ? round($lessonObtained / $lessonPossible * 100, 1) : null,
                'status'  => $lessonStatus,
                // Short, chart/table-friendly label - this lesson's position
                // within THIS list (gradable-only), not its raw sort_order,
                // so "L1" in the trend chart always lines up with row 1 of
                // the table right below it, with no gaps for skipped lessons.
                'label'   => 'L' . (count($lessonRows) + 1),
            ];
        }

        // Alphabetical (the order $students was already queried in), never
        // by score - a student is judged against their own earlier work,
        // not ranked against classmates. See _progress-report-block's
        // "Student scores" table, which used to sort this descending and
        // badge the top row - removed for the same reason.
        $studentRows = $students->map(function ($student) use ($studentTotals) {
            $t = $studentTotals[$student->id];
            return [
                'student' => $student,
                'graded'  => $t['graded'],
                'pct'     => $t['possible'] > 0 ? round($t['obtained'] / $t['possible'] * 100, 1) : null,
            ];
        })->values();

        $lessonPcts  = collect($lessonRows)->pluck('avgPct')->filter(fn ($v) => $v !== null);
        $classAvgPct = $lessonPcts->isNotEmpty() ? round($lessonPcts->avg(), 1) : null;

        $statusCounts = collect($lessonRows)->countBy('status');

        usort($recentActivity, fn ($a, $b) => $b['at'] <=> $a['at']);
        $recentActivity = array_slice($recentActivity, 0, 8);

        return [
            'students'           => $students,
            'lessonRows'         => $lessonRows,
            'studentRows'        => $studentRows,
            'totalGraded'        => $totalGraded,
            'totalSlots'         => $totalSlots,
            'classAvgPct'        => $classAvgPct,
            'lessonsWithItems'   => count($lessonRows),
            'approvedLessons'    => $classes->where('review_status', ProgramClass::APPROVED)->count(),
            'totalLessons'       => $classes->count(),
            'pendingSubmissions' => $pendingSubmissions,
            'recentActivity'     => $recentActivity,
            'statusCounts'       => [
                'completed'   => (int) ($statusCounts['completed'] ?? 0),
                'in_progress' => (int) ($statusCounts['in_progress'] ?? 0),
                'not_started' => (int) ($statusCounts['not_started'] ?? 0),
            ],
        ];
    }

    /** The single-student counterpart to progressForProgram() above - what
     *  a student's own "My Courses" page reads. Only Approved lessons,
     *  and only this one student's own marks (the eager load itself is
     *  scoped to them, so a classmate's mark row never even loads into
     *  memory here). Keyed by program_class_id rather than a plain list,
     *  since the student view looks a lesson's row up by id while walking
     *  the same program->programClasses() list Course Details shows. */
    public function progressForStudent(Program $program, Student $student): array
    {
        return $this->studentBreakdown($program, $student, true);
    }

    /** What clicking a student's name on the teacher-facing Progress &
     *  Report's "Student scores" table opens - the same per-student
     *  breakdown as progressForStudent(), but across every lesson with
     *  gradable items regardless of review status, not just Approved
     *  ones, since a teacher can grade a lesson before it's approved and
     *  should still see that mark here. */
    public function studentBreakdownForTeacher(Program $program, Student $student): array
    {
        return $this->studentBreakdown($program, $student, false);
    }

    private function studentBreakdown(Program $program, Student $student, bool $approvedOnly): array
    {
        $classes = $program->programClasses()
            ->when($approvedOnly, fn ($q) => $q->approved())
            ->with(['marks' => fn ($q) => $q->where('student_id', $student->id), 'materials'])
            ->orderBy('sort_order')
            ->get();

        $lessonRows  = [];
        $obtained    = 0.0;
        $possible    = 0.0;
        $graded      = 0;
        $totalSlots  = 0;
        $lessonPcts  = [];

        foreach ($classes as $class) {
            $items = $class->gradableItems();
            if (empty($items)) {
                continue;
            }

            $itemRows       = [];
            $lessonObtained = 0.0;
            $lessonPossible = 0.0;
            $lessonGraded   = 0;
            foreach ($items as $type => $item) {
                $mark  = $class->marks->firstWhere('assessment_type', $type);
                $value = $mark?->marks;

                if ($value !== null) {
                    $graded++;
                    $lessonGraded++;
                    if ($item['max_marks']) {
                        $obtained += $value;
                        $possible += $item['max_marks'];
                        $lessonObtained += $value;
                        $lessonPossible += $item['max_marks'];
                    }
                }

                $itemRows[$type] = ['title' => $item['title'], 'max_marks' => $item['max_marks'], 'marks' => $value, 'mark' => $mark];
            }

            $totalSlots += count($items);
            $lessonRows[$class->id] = [
                'class' => $class,
                'items' => $itemRows,
                // The Lesson-wise progress table shows one total per lesson
                // rather than every item's own mark (see Progress & Report's
                // 'Score' column) - this is what it reads.
                'totals' => [
                    'obtained' => $lessonObtained,
                    'possible' => $lessonPossible,
                    'graded'   => $lessonGraded,
                    'count'    => count($items),
                ],
            ];

            // One point per lesson (its own average, if it has more than one
            // graded item) - the same L1/L2/... trend series progressReport()
            // builds for the teacher-facing individual view, kept here too so
            // a student's own Progress & Report can plot the same chart.
            if ($lessonPossible > 0) {
                $lessonPcts[] = ['label' => 'L' . (count($lessonRows)), 'pct' => round($lessonObtained / $lessonPossible * 100, 1)];
            }
        }

        $labels     = array_column($lessonPcts, 'label');
        $scores     = array_column($lessonPcts, 'pct');
        $classified = $this->classifySeries($scores);

        return [
            'lessonRows' => $lessonRows,
            'graded'     => $graded,
            'totalSlots' => $totalSlots,
            // Raw sums, not just the rounded 'pct' below - so a caller
            // combining several programs' breakdowns (Progress & Report's
            // "All courses" view) can total them accurately instead of
            // averaging already-rounded percentages.
            'obtained'   => $obtained,
            'possible'   => $possible,
            'pct'        => $possible > 0 ? round($obtained / $possible * 100, 1) : null,
            'labels'     => $labels,
            'scores'     => $scores,
            'band'       => $classified['band'],
            'status'     => $classified['status'],
            'delta'      => count($scores) >= 2 ? round(end($scores) - $scores[0], 1) : null,
        ];
    }

    /** A student submitting their own work for one gradable item on a
     *  lesson. The 4 fixed Quiz/Project/Worksheet/Assignment types keep
     *  their original single file-or-link convention (submission_
     *  storage_key/link_url columns); a 'material_{id}' type (a teacher-
     *  made-gradable Material - see ProgramClassMaterial::isGradable())
     *  instead accepts SEVERAL files/a link at once, stored in
     *  submission_files - a student attaching 2-3 photos of handwritten
     *  work doesn't have to pick just one. Only ever touches submission_*
     *  columns; marks/graded_by/graded_at are left exactly as they were;
     *  grading is the teacher's separate action via save() above. */
    public function submitForStudent(ProgramClass $class, Student $student, string $type, $request): array
    {
        if (!array_key_exists($type, $class->gradableItems())) {
            return $this->responseWithError(___('alert.not_found'), []);
        }

        $mark = ProgramClassMark::firstOrNew([
            'program_class_id' => $class->id,
            'assessment_type'  => $type,
            'student_id'       => $student->id,
        ]);

        // A student can change their mind and resubmit (wrong link pasted
        // by accident, say) right up until it's graded - once marks exist
        // the submission is the record a mark was given against, so it's
        // locked from here on.
        if ($mark->exists && $mark->isGraded()) {
            return $this->responseWithError('This has already been graded - ask your teacher if you need to change it.', []);
        }

        if (str_starts_with($type, 'material_')) {
            $linkUrl = trim((string) $request->input('link_url'));
            $files   = (array) $request->file('files', []);

            $entries = [];
            foreach ($files as $file) {
                if (!$file) {
                    continue;
                }
                if (!$file->isValid()) {
                    if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                        return $this->responseWithError('One of those files is too large for this server to accept right now - try a smaller photo, or paste a link instead.', []);
                    }
                    return $this->responseWithError("A file didn't upload properly (code {$file->getError()}) - try again.", []);
                }

                $uploaded = $this->storage->upload($file, 'program-class-submissions');
                if (!$uploaded['ok']) {
                    return $this->responseWithError($uploaded['message'], []);
                }

                $entries[] = ['storage_key' => $uploaded['storage_key'], 'original_filename' => $uploaded['original_filename']];
            }
            if ($linkUrl !== '') {
                $entries[] = ['link_url' => $linkUrl];
            }

            if (empty($entries)) {
                return $this->responseWithError('Add a link or choose at least one file before submitting.', []);
            }

            $mark->submission_files             = $entries;
            $mark->submission_link_url          = null;
            $mark->submission_storage_key       = null;
            $mark->submission_original_filename = null;
        } else {
            $linkUrl = trim((string) $request->input('link_url'));
            $file    = $request->file('file');

            if ($file) {
                if (!$file->isValid()) {
                    if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                        return $this->responseWithError('That file is too large for this server to accept right now - try a smaller photo, or paste a link instead.', []);
                    }
                    return $this->responseWithError("The file didn't upload properly (code {$file->getError()}) - try again.", []);
                }

                $uploaded = $this->storage->upload($file, 'program-class-submissions');
                if (!$uploaded['ok']) {
                    return $this->responseWithError($uploaded['message'], []);
                }

                $mark->submission_storage_key       = $uploaded['storage_key'];
                $mark->submission_original_filename = $uploaded['original_filename'];
                $mark->submission_link_url          = null;
            } elseif ($linkUrl !== '') {
                $mark->submission_link_url          = $linkUrl;
                $mark->submission_storage_key       = null;
                $mark->submission_original_filename = null;
            } else {
                return $this->responseWithError('Add a link or choose a file before submitting.', []);
            }
        }

        $mark->submission_note = trim((string) $request->input('note')) ?: null;
        $mark->submitted_at    = now();
        $mark->save();

        $this->notifySubmission($class, $student, $type);

        return $this->responseWithSuccess('Submitted.', []);
    }

    /** Tells every teacher assigned to this program (Program::teachers(),
     *  same roster ProgramLiveClassController already notifies students
     *  from) that a student handed something in, via the existing
     *  SystemNotification bell/dashboard card - no new table, see
     *  PortalNotifier. */
    private function notifySubmission(ProgramClass $class, Student $student, string $type): void
    {
        $itemTitle = $class->gradableItems()[$type]['title'] ?? 'an item';
        $title     = 'New submission: ' . ($class->program->title ?? 'Course');
        $message   = $student->full_name . ' submitted ' . $itemTitle . ' for ' . $class->title . '.';
        $url       = route('program-class-grading.index', ['program' => $class->program_id]);

        foreach ($class->program->teachers as $teacher) {
            \App\Services\Portal\PortalNotifier::send($teacher->user_id, $title, $message, $url);
        }
    }

    /** The auto-graded counterpart to submitForStudent() - a CSV-backed
     *  quiz (see QuizEngineService) grades itself the moment the student
     *  submits, so taking it IS the submission; this writes the result
     *  straight into marks/graded_at, bypassing the manual Grade page
     *  entirely. graded_by stays null ("system-graded", not a staff
     *  member) - isGraded() only ever checks marks !== null, so nothing
     *  else has to know the difference. */
    public function autoGradeQuiz(ProgramClass $class, Student $student, float $earnedMarks): ProgramClassMark
    {
        return ProgramClassMark::updateOrCreate(
            [
                'program_class_id' => $class->id,
                'assessment_type'  => ProgramClassMark::QUIZ,
                'student_id'       => $student->id,
            ],
            [
                'marks'       => $earnedMarks,
                'graded_by'   => null,
                'graded_at'   => now(),
                'submitted_at' => now(),
            ]
        );
    }

    /** A parent's weekly child report: across every one of the student's
     *  active enrolled programs, this method pulls whatever gradable items
     *  were actually graded in the last 7 days (not a calendar week - a
     *  rolling window, so the report is never empty just because today
     *  happens to be a Monday) and sorts them worst-first so the lowest-
     *  scoring ones can be flagged as "weak areas". Each program block also
     *  carries its all-time progressForStudent() so the report can show
     *  overall standing (ahead/on_track/needs_support) even in a week with
     *  nothing newly graded. Only items with a max_marks set are included -
     *  same rule progressForStudent() applies - since a percentage can't be
     *  formed without one. */
    public function weeklyReportForStudent(Student $student, $programs): array
    {
        $programBlocks = [];
        $allWeekRows   = [];

        foreach ($programs as $program) {
            $overall = $this->progressForStudent($program, $student);

            $marks = ProgramClassMark::where('student_id', $student->id)
                ->whereNotNull('marks')
                ->where('graded_at', '>=', now()->subDays(7))
                ->whereHas('programClass', fn ($q) => $q->where('program_id', $program->id)->approved())
                ->with('programClass')
                ->get();

            $weekRows = [];
            foreach ($marks as $mark) {
                $item = $mark->programClass->gradableItems()[$mark->assessment_type] ?? null;
                if (!$item || !$item['max_marks']) {
                    continue;
                }

                $weekRows[] = [
                    'program'   => $program,
                    'lesson'    => $mark->programClass,
                    'itemTitle' => $item['title'],
                    'marks'     => $mark->marks,
                    'maxMarks'  => $item['max_marks'],
                    'pct'       => round($mark->marks / $item['max_marks'] * 100, 1),
                    'gradedAt'  => $mark->graded_at,
                ];
            }

            usort($weekRows, fn ($a, $b) => $a['pct'] <=> $b['pct']);

            $programBlocks[] = [
                'program'    => $program,
                'overall'    => $overall,
                'weekRows'   => $weekRows,
                'weekAvgPct' => count($weekRows) ? round(collect($weekRows)->avg('pct'), 1) : null,
            ];

            $allWeekRows = array_merge($allWeekRows, $weekRows);
        }

        usort($allWeekRows, fn ($a, $b) => $a['pct'] <=> $b['pct']);

        return [
            'programs'        => $programBlocks,
            // Worst 3 across every course, not just the worst per course -
            // a parent with one struggling course shouldn't have it diluted
            // by picking one "weak area" from each of several courses that
            // are all doing fine.
            'weakAreas'       => array_slice($allWeekRows, 0, 3),
            'weekGradedCount' => count($allWeekRows),
            'weekAvgPct'      => count($allWeekRows) ? round(collect($allWeekRows)->avg('pct'), 1) : null,
        ];
    }

    /** The "Grading" page's data: every lesson with at least one gradable
     *  item, across whichever programs the viewer can see (already
     *  filtered to just one program if they picked one), each with its
     *  own graded/awaiting-marks/no-hand-ins-yet breakdown - plus the
     *  same three numbers totalled, for the stat cards at the top. Mirrors
     *  the Homework "quest log" page's shape (same idea: filter, stat
     *  cards, a table of gradable work with a Grade action), but reusing
     *  our own simpler per-lesson grading screen rather than Homework's
     *  AJAX/modal machinery - there's no separate submission workflow to
     *  replicate here. */
    public function gradingOverview(array $programIds, ?int $selectedProgramId): array
    {
        $classes = ProgramClass::with(['program.students', 'marks', 'materials'])
            ->whereIn('program_id', $programIds)
            ->when($selectedProgramId, fn ($q) => $q->where('program_id', $selectedProgramId))
            ->orderBy('program_id')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($c) => !empty($c->gradableItems()))
            ->values();

        $graded    = 0;
        $needMarks = 0;
        $noHandIns = 0;
        $rows      = [];

        foreach ($classes as $class) {
            $items    = $class->gradableItems();
            $students = $class->program->students;

            $lessonGraded    = 0;
            $lessonNeedMarks = 0;
            $lessonNoHandIns = 0;

            foreach ($items as $type => $item) {
                foreach ($students as $student) {
                    $mark = $class->marks->first(fn ($m) => (int) $m->student_id === $student->id && $m->assessment_type === $type);

                    if ($mark && $mark->marks !== null) {
                        $lessonGraded++;
                    } elseif ($mark && $mark->isSubmitted()) {
                        $lessonNeedMarks++;
                    } else {
                        $lessonNoHandIns++;
                    }
                }
            }

            $graded    += $lessonGraded;
            $needMarks += $lessonNeedMarks;
            $noHandIns += $lessonNoHandIns;

            $rows[] = [
                'class'     => $class,
                'items'     => $items,
                'graded'    => $lessonGraded,
                'needMarks' => $lessonNeedMarks,
                'noHandIns' => $lessonNoHandIns,
                'total'     => count($items) * $students->count(),
            ];
        }

        return [
            'rows'  => $rows,
            'stats' => ['graded' => $graded, 'needMarks' => $needMarks, 'noHandIns' => $noHandIns],
        ];
    }

    /** How far above/below a student's own early scores still counts as
     *  "on track" - auto-derived per student from their own first few
     *  scores, never from a classmate, so this needs no setup and works
     *  for every program on day one. Tune these two margins if real data
     *  shows them too strict/loose; nothing else depends on the numbers. */
    private const BAND_BELOW_MARGIN = 10;
    private const BAND_ABOVE_MARGIN = 25;

    /** Turns one student's own ordered score series into an "expected
     *  range" (from their own earliest scores) plus a status describing
     *  only their most recent score against that range - never a
     *  classmate's. Fewer than 3 scores isn't enough to say anything
     *  meaningful yet, so that's its own "baseline" status rather than a
     *  guess. */
    private function classifySeries(array $scores): array
    {
        $n = count($scores);
        if ($n < 3) {
            return ['band' => null, 'status' => 'baseline'];
        }

        $baseline = array_slice($scores, 0, 3);
        $avg      = array_sum($baseline) / count($baseline);
        $low      = max(0, round($avg - self::BAND_BELOW_MARGIN));
        $high     = min(100, round($avg + self::BAND_ABOVE_MARGIN));
        $latest   = end($scores);

        $status = 'on_track';
        if ($latest > $high) {
            $status = 'ahead';
        } elseif ($latest < $low) {
            $status = 'needs_support';
        }

        return ['band' => [$low, $high], 'status' => $status];
    }

    /** The single "Progress" tab's data for one program - the whole class
     *  (when $onlyStudent is null) or one student's own growth series
     *  (when given), optionally narrowed to a single gradable type
     *  (quiz/project/worksheet/assignment - a gradable Material's own
     *  'material_{id}' key isn't one of this filter's options, it just
     *  shows up when nothing narrows the list). Same per-lesson loop shape
     *  progressForProgram() uses (lessonRows/studentRows/recentActivity/
     *  statusCounts etc. - see class-content/_progress-report-block.blade.php,
     *  the clearer of the app's two former Progress Reports builds, kept
     *  as its visual/data model here), folded together with the
     *  class-vs-own-pace classification (classifySeries()) and per-student
     *  drill-down the Learning Hub build had instead. Deliberately never
     *  ranks or sorts students by score - only counts how many sit in each
     *  of their own-pace statuses. Kept as its own method rather than
     *  merged into progressForProgram() itself, so that method's existing
     *  callers (the 4 category Progress & Report pages, the student panel)
     *  keep their exact current behaviour untouched. */
    public function progressReport(Program $program, ?Student $onlyStudent, ?string $taskType): array
    {
        $students = $program->students()->orderBy('first_name')->get();
        $classes  = $program->programClasses()->with('marks', 'materials')->orderBy('sort_order')->get();

        $studentTotals = $students->mapWithKeys(fn ($s) => [$s->id => ['obtained' => 0.0, 'possible' => 0.0, 'graded' => 0]])->all();
        $series        = $students->mapWithKeys(fn ($s) => [$s->id => []])->all();

        $lessonRows     = [];
        $totalGraded    = 0;
        $totalSlots     = 0;
        $pendingSubmissions = [];
        $recentActivity     = [];

        foreach ($classes as $class) {
            $items = $class->gradableItems();
            if ($taskType) {
                $items = isset($items[$taskType]) ? [$taskType => $items[$taskType]] : [];
            }
            if (empty($items)) {
                continue;
            }

            $label          = 'L' . (count($lessonRows) + 1);
            $lessonObtained = 0.0;
            $lessonPossible = 0.0;
            $lessonGraded   = 0;
            $lessonPending  = 0;
            $lessonSlots    = count($items) * $students->count();

            foreach ($items as $type => $item) {
                foreach ($students as $student) {
                    $mark = $class->marks->first(fn ($m) => (int) $m->student_id === $student->id && $m->assessment_type === $type);
                    if (!$mark || $mark->marks === null) {
                        if ($mark && $mark->isSubmitted()) {
                            $lessonPending++;
                            $pendingSubmissions[] = ['student' => $student, 'class' => $class, 'itemTitle' => $item['title'], 'mark' => $mark];
                            $recentActivity[] = ['type' => 'submitted', 'at' => $mark->submitted_at, 'student' => $student, 'class' => $class, 'itemTitle' => $item['title'], 'mark' => $mark];
                        }
                        continue;
                    }

                    $lessonGraded++;
                    $totalGraded++;
                    $studentTotals[$student->id]['graded']++;

                    if ($mark->graded_at) {
                        $recentActivity[] = ['type' => 'graded', 'at' => $mark->graded_at, 'student' => $student, 'class' => $class, 'itemTitle' => $item['title'], 'marks' => $mark->marks, 'maxMarks' => $item['max_marks']];
                    }

                    if ($item['max_marks']) {
                        $lessonObtained += $mark->marks;
                        $lessonPossible += $item['max_marks'];
                        $studentTotals[$student->id]['obtained'] += $mark->marks;
                        $studentTotals[$student->id]['possible'] += $item['max_marks'];
                        $series[$student->id][] = ['label' => $label, 'pct' => round($mark->marks / $item['max_marks'] * 100, 1)];
                    }
                }
            }

            $totalSlots += $lessonSlots;

            $lessonStatus = 'not_started';
            if ($lessonSlots > 0) {
                if ($lessonGraded === $lessonSlots) {
                    $lessonStatus = 'completed';
                } elseif ($lessonGraded > 0 || $lessonPending > 0) {
                    $lessonStatus = 'in_progress';
                }
            }

            $lessonRows[] = [
                'class'  => $class,
                'items'  => $items,
                'graded' => $lessonGraded,
                'total'  => $lessonSlots,
                'avgPct' => $lessonPossible > 0 ? round($lessonObtained / $lessonPossible * 100, 1) : null,
                'status' => $lessonStatus,
                'label'  => $label,
            ];
        }

        if ($onlyStudent) {
            $own        = $series[$onlyStudent->id] ?? [];
            // A student can have more than one gradable item per lesson
            // (e.g. both a Quiz and a Worksheet) when $taskType is empty -
            // collapse those down to one point per lesson label (its own
            // average) so the trend chart doesn't plot two x values at "L3".
            $byLabel    = collect($own)->groupBy('label');
            $labels     = $byLabel->keys()->values()->all();
            $scores     = $byLabel->map(fn ($g) => round($g->avg('pct'), 1))->values()->all();
            $classified = $this->classifySeries($scores);

            return [
                'mode'    => 'individual',
                'student' => $onlyStudent,
                'labels'  => $labels,
                'scores'  => $scores,
                'band'    => $classified['band'],
                'status'  => $classified['status'],
                'delta'   => count($scores) >= 2 ? round(end($scores) - $scores[0], 1) : null,
            ];
        }

        $counts        = ['ahead' => 0, 'on_track' => 0, 'needs_support' => 0, 'baseline' => 0];
        $studentStatus = [];
        $deltas        = [];

        foreach ($students as $student) {
            $byLabel    = collect($series[$student->id] ?? [])->groupBy('label');
            $scores     = $byLabel->map(fn ($g) => round($g->avg('pct'), 1))->values()->all();
            $classified = $this->classifySeries($scores);
            $counts[$classified['status']]++;
            $studentStatus[$student->id] = $classified['status'];
            if (count($scores) >= 2) {
                $deltas[] = end($scores) - $scores[0];
            }
        }

        $studentRows = $students->map(function ($student) use ($studentTotals) {
            $t = $studentTotals[$student->id];
            return [
                'student' => $student,
                'graded'  => $t['graded'],
                'pct'     => $t['possible'] > 0 ? round($t['obtained'] / $t['possible'] * 100, 1) : null,
            ];
        })->values();

        $lessonPcts  = collect($lessonRows)->pluck('avgPct')->filter(fn ($v) => $v !== null);
        $classAvgPct = $lessonPcts->isNotEmpty() ? round($lessonPcts->avg(), 1) : null;
        $statusCounts = collect($lessonRows)->countBy('status');

        usort($recentActivity, fn ($a, $b) => $b['at'] <=> $a['at']);
        $recentActivity = array_slice($recentActivity, 0, 8);

        return [
            'mode'               => 'class',
            'students'           => $students,
            'studentStatus'      => $studentStatus,
            'counts'             => $counts,
            'lessonRows'         => $lessonRows,
            'studentRows'        => $studentRows,
            'avgImprovement'     => $deltas ? round(array_sum($deltas) / count($deltas), 1) : null,
            'totalGraded'        => $totalGraded,
            'totalSlots'         => $totalSlots,
            'classAvgPct'        => $classAvgPct,
            'lessonsWithItems'   => count($lessonRows),
            'approvedLessons'    => $classes->where('review_status', ProgramClass::APPROVED)->count(),
            'totalLessons'       => $classes->count(),
            'pendingSubmissions' => $pendingSubmissions,
            'recentActivity'     => $recentActivity,
            'statusCounts'       => [
                'completed'   => (int) ($statusCounts['completed'] ?? 0),
                'in_progress' => (int) ($statusCounts['in_progress'] ?? 0),
                'not_started' => (int) ($statusCounts['not_started'] ?? 0),
            ],
        ];
    }
}
