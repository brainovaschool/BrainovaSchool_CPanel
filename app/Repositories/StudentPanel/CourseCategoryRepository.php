<?php

namespace App\Repositories\StudentPanel;

use App\Models\StudentInfo\Student;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use App\Models\WebsiteSetup\ProgramClass;
use App\Models\WebsiteSetup\ProgramClassMaterial;
use App\Repositories\WebsiteSetup\ProgramClassMarkRepository;
use App\Services\B2Storage;
use App\Services\FilePreviewService;
use App\Traits\ReturnFormatTrait;

/** The student-facing counterpart to the admin/teacher/coordinator
 *  per-category pages (Homeschooling, Academics Boost, Beyond Academics,
 *  Beyond Screens) - same Overview / Course Details / Progress & Report
 *  split into 3 separate pages, but scoped to this one student's own
 *  enrolled Programs in that category, with only Approved lessons and
 *  only their own marks/submissions. */
class CourseCategoryRepository
{
    use ReturnFormatTrait;

    /** Slug (used in the URL and sidebar) -> the fixed display title this
     *  page has always shown, regardless of whatever the category is
     *  currently named in Website Setup > Course Catalogue > Program
     *  Category (same "route/controller/view keep the old internal name,
     *  only the category name changed" convention the admin-side
     *  OverviewControllers already use) - NOT used to look the category
     *  up in the DB (see CATEGORY_KEYS below for that), only to label
     *  this slug's pages. */
    public const CATEGORIES = [
        'homeschooling'    => 'Homeschooling',
        'academics-boost'  => 'Academics Boost',
        'beyond-academics' => 'Beyond Academics',
        'beyond-screens'   => 'Beyond Screens',
    ];

    /** Same 4 slugs -> the ProgramCategory's stable `key`, used to find
     *  the actual row. Separate from CATEGORIES above (a display title)
     *  because matching on the admin-editable `name` is what broke this
     *  once already - the category was named "Beyond Acedamics" (typo)
     *  everywhere including the DB row itself, fixed with a one-time data
     *  rename in MigrationRunnerController (website fix list T8), and
     *  again when "Academics Boost"/"Homeschooling" were later renamed
     *  for branding. `key` is written once by that same migration's
     *  backfill and never touched by the category edit form, so a future
     *  rename can never cause this lookup to miss again - see
     *  teachesInCategory()'s own comment for the same fix on the
     *  teacher/admin side. */
    private const CATEGORY_KEYS = [
        'homeschooling'    => 'homeschooling',
        'academics-boost'  => 'academics_boost',
        'beyond-academics' => 'beyond_academics',
        'beyond-screens'   => 'beyond_screens',
    ];

    private ProgramClassMarkRepository $markRepo;
    private B2Storage $storage;
    private FilePreviewService $preview;

    public function __construct(ProgramClassMarkRepository $markRepo, B2Storage $storage, FilePreviewService $preview)
    {
        $this->markRepo = $markRepo;
        $this->storage  = $storage;
        $this->preview  = $preview;
    }

    private function category(string $slug): ?ProgramCategory
    {
        $categoryKey = self::CATEGORY_KEYS[$slug] ?? null;
        return $categoryKey ? ProgramCategory::where('key', $categoryKey)->with('upload')->first() : null;
    }

    /** The student-facing Course Details URL for a Program - NOT
     *  WebsiteSetup\ProgramClassRepository::courseDetailsUrl(), which
     *  always points at the admin/teacher route (AdminPanel-gated, so a
     *  student hitting it gets refused) - this is what a student-facing
     *  "Back to Course" link (e.g. the take-quiz page) needs instead. */
    public function courseDetailsUrl(Program $program): string
    {
        $slug = array_search($program->category?->key, self::CATEGORY_KEYS, true);
        if ($slug === false) {
            return route('student-panel-dashboard.index');
        }

        return route('student-panel-course.course-details', $slug) . '?program=' . $program->id;
    }

    /** Same mapping as courseDetailsUrl() above, for Progress & Report -
     *  Learning Hub > Courses (the student-facing counterpart to the
     *  admin/teacher one) links each enrolled course to both. */
    public function progressReportUrl(Program $program): string
    {
        $slug = array_search($program->category?->key, self::CATEGORY_KEYS, true);
        if ($slug === false) {
            return route('student-panel-dashboard.index');
        }

        return route('student-panel-course.progress-report', $slug) . '?program=' . $program->id;
    }

    /** This student's own enrolled, active Programs in this category -
     *  what both Course Details and Progress & Report pick a course
     *  from. Deliberately NOT what the Overview page's Featured Courses
     *  shows (that's every active program in the category, not just
     *  theirs). */
    private function enrolledPrograms(Student $student, string $slug, ?ProgramCategory $category)
    {
        return $student->programs()->active()
            ->when($category, fn ($q) => $q->where('program_category_id', $category->id))
            ->orderBy('sort_order')
            ->get();
    }

    public function overviewData(string $slug): array
    {
        $category = $this->category($slug);

        // Featured Courses: every active program in this category, same as
        // the admin/teacher page's own Featured Courses - a catalog to
        // browse, not scoped to what this student happens to be enrolled
        // in (that scoping only applies to Course Details/Progress &
        // Report, where real lesson content and grades live).
        $featured = Program::active()
            ->when($category, fn ($q) => $q->where('program_category_id', $category->id))
            ->orderBy('sort_order')
            ->with('upload')
            ->take(8)
            ->get();

        return ['category' => $category, 'featured' => $featured];
    }

    public function courseDetailsData(Student $student, string $slug, ?int $programId): array
    {
        $programs = $this->enrolledPrograms($student, $slug, $this->category($slug));

        $selectedOption = $programId ? $programs->firstWhere('id', $programId) : null;
        $selectedOption = $selectedOption ?? $programs->first();

        $selectedProgram = $selectedOption
            ? Program::with([
                'teachers',
                // Same Unit -> Module grouping the admin/teacher Course
                // Details page shows - a lesson with no program_module_id
                // still falls back to a flat list below them (see the
                // blade), same as there. units.materials/units.modules.
                // materials are a Module's/Unit's OWN resources (e.g.
                // "Unit 1 test"), separate from any lesson's.
                'units.modules',
                'units.materials' => fn ($mq) => $mq->visible()->orderBy('sort_order'),
                'units.modules.materials' => fn ($mq) => $mq->visible()->orderBy('sort_order'),
                'programClasses' => fn ($q) => $q->approved()
                    ->with([
                        // A resource a teacher has toggled off stays
                        // invisible here, same as the admin/teacher page's
                        // own student-facing view of it - this student
                        // never gets a material id to call the preview
                        // route with in the first place.
                        'materials' => fn ($mq) => $mq->visible()->orderBy('sort_order'),
                        'activities',
                        'outcomes',
                    ])->withCount('quizQuestions'),
            ])->find($selectedOption->id)
            : null;

        // Course Details shows each gradable item's submission/grade status
        // (and is where the student submits from), so it needs this
        // student's own mark data just as much as Progress & Report does -
        // missing this left every item looking un-submitted even right
        // after a successful submission.
        $progress = $selectedProgram ? $this->markRepo->progressForStudent($selectedProgram, $student) : null;

        return ['programs' => $programs, 'selectedProgram' => $selectedProgram, 'progress' => $progress];
    }

    /** Course Details' own Resources preview button - re-derives "is this
     *  student actually enrolled in the program this resource belongs to"
     *  from the database on every call (not just once when the page
     *  loaded), same reasoning as submit() below. A hidden (is_visible =
     *  false) resource is refused even to an enrolled student, since the
     *  teacher who toggled it off never meant for it to be reachable by
     *  id either. */
    public function materialPreviewData(Student $student, int $materialId): array
    {
        $row = ProgramClassMaterial::with(['programClass.program', 'module.unit.program', 'unit.program'])->find($materialId);
        if (!$row || !$row->is_visible) {
            return ['type' => 'none'];
        }
        // Only a Lesson-owned resource needs its lesson to be Approved - a
        // Module/Unit has no review workflow of its own (see ProgramUnit's
        // own doc comment, "an organisational label"), so this check only
        // applies when program_class_id is actually set.
        if ($row->program_class_id && (!$row->programClass || !$row->programClass->isApproved())) {
            return ['type' => 'none'];
        }

        $program = $row->resolveProgram();
        if (!$program) {
            return ['type' => 'none'];
        }

        $enrolled = $student->programs()->active()->where('programs.id', $program->id)->exists();
        if (!$enrolled) {
            return ['type' => 'denied'];
        }

        $fileUrl = $row->storage_key ? $this->storage->temporaryDownloadUrl($row->storage_key, 1800) : $row->url;

        return $this->preview->resolve($fileUrl, $row->original_filename ?: $row->label, $row->description);
    }

    /** The Parent Portal's weekly child report - deliberately NOT scoped
     *  to one category/course like Course Details and Progress & Report
     *  are (those are picked per-course because a student browses one
     *  course's lessons at a time), since a parent's report is about the
     *  CHILD, across every active course they're enrolled in at once. */
    public function parentWeeklyReportData(Student $student): array
    {
        $programs = $student->programs()->active()->orderBy('sort_order')->get();

        return $this->markRepo->weeklyReportForStudent($student, $programs);
    }

    public function progressReportData(Student $student, string $slug, ?int $programId, bool $all = false): array
    {
        $programs = $this->enrolledPrograms($student, $slug, $this->category($slug));

        if ($all) {
            return $this->progressReportDataForAll($student, $programs);
        }

        $selectedOption = $programId ? $programs->firstWhere('id', $programId) : null;
        $selectedOption = $selectedOption ?? $programs->first();

        $selectedProgram = $selectedOption
            ? Program::with(['programClasses.marks'])->find($selectedOption->id)
            : null;

        $progress = $selectedProgram ? $this->markRepo->progressForStudent($selectedProgram, $student) : null;

        return [
            'programs'        => $programs,
            'selectedProgram' => $selectedProgram,
            'progress'        => $progress,
            'allMode'         => false,
            'courseBlocks'    => $selectedProgram ? [['program' => $selectedProgram, 'progress' => $progress]] : [],
        ];
    }

    /** "All courses" Progress & Report: every course the student is
     *  enrolled in within this category, combined into one overall total
     *  for the stat cards, plus each course's own Lesson-wise progress
     *  table underneath its own heading (courseBlocks, one per program -
     *  _progress-report-block.blade.php renders a heading above each only
     *  when there's more than one). One combined line per course on the
     *  same score-trend chart, not one merged line - each course's own
     *  lesson sequence/count is unrelated to another's, so only
     *  'courseSeries' (one labels/scores pair per course) is filled in;
     *  the single-course 'labels'/'scores'/'band' stay empty here. */
    private function progressReportDataForAll(Student $student, $programs): array
    {
        $courseBlocks = [];
        $courseSeries = [];
        $obtained     = 0.0;
        $possible     = 0.0;
        $graded       = 0;
        $totalSlots   = 0;

        foreach ($programs as $option) {
            $program = Program::with(['programClasses.marks'])->find($option->id);
            if (!$program) {
                continue;
            }

            $progress = $this->markRepo->progressForStudent($program, $student);
            $courseBlocks[] = ['program' => $program, 'progress' => $progress];

            if (!empty($progress['scores'])) {
                $courseSeries[] = [
                    'title'  => $program->title,
                    'labels' => $progress['labels'],
                    'scores' => $progress['scores'],
                ];
            }

            $obtained   += $progress['obtained'];
            $possible   += $progress['possible'];
            $graded     += $progress['graded'];
            $totalSlots += $progress['totalSlots'];
        }

        $overall = [
            'graded'       => $graded,
            'totalSlots'   => $totalSlots,
            'obtained'     => $obtained,
            'possible'     => $possible,
            'pct'          => $possible > 0 ? round($obtained / $possible * 100, 1) : null,
            'labels'       => [],
            'scores'       => [],
            'band'         => null,
            'status'       => null,
            'delta'        => null,
            'courseSeries' => $courseSeries,
        ];

        return [
            'programs'        => $programs,
            'selectedProgram' => null,
            'progress'        => $overall,
            'allMode'         => true,
            'courseBlocks'    => $courseBlocks,
        ];
    }

    /** A student submitting their own work for one gradable item - re-
     *  derives both "is this lesson actually live" and "is this student
     *  actually enrolled in it" from the database rather than trusting
     *  the posted ids alone. */
    public function submit(Student $student, $request): array
    {
        $class = ProgramClass::with('program', 'materials')->find($request->input('program_class_id'));
        if (!$class || !$class->isApproved()) {
            return $this->responseWithError(___('alert.not_found'), []);
        }

        $enrolled = $student->programs()->active()->where('programs.id', $class->program_id)->exists();
        if (!$enrolled) {
            return $this->responseWithError("You're not enrolled in this course.", []);
        }

        return $this->markRepo->submitForStudent($class, $student, (string) $request->input('assessment_type'), $request);
    }
}
