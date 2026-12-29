<?php

namespace App\Http\Controllers\ParentPanel;

use App\Http\Controllers\Controller;
use App\Models\StudentInfo\ParentGuardian;
use App\Models\StudentInfo\Student;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use App\Repositories\StudentPanel\CourseCategoryRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/** Parent-facing Course Details + Weekly Report. Reuses the student-facing
 *  repository's data (CourseCategoryRepository, ProgramClassMarkRepository)
 *  but renders its OWN views, not the student's lesson-by-lesson Resources
 *  list - a parent only needs to know which lesson their child is on, how
 *  they're scoring overall, and (on the separate Weekly Report page) where
 *  they've struggled in the last 7 days. No lesson plans/presentations/
 *  worksheets ever reach a parent's screen here. Same "pick a child"
 *  session-remembered pattern as ParentPanel's Class Content/Homework pages
 *  (see ClassContentController). */
class CourseCategoryController extends Controller
{
    private $repo;

    public function __construct(CourseCategoryRepository $repo)
    {
        $this->repo = $repo;
    }

    private function children(): Collection
    {
        $parent = ParentGuardian::where('user_id', Auth::user()->id)->first();
        return $parent ? Student::where('parent_guardian_id', $parent->id)->get() : collect();
    }

    private function selectedStudent(Collection $children): ?Student
    {
        $studentId = (int) Session::get('student_id');
        return $studentId ? $children->firstWhere('id', $studentId) : null;
    }

    private function assertCategory(string $category): void
    {
        if (!array_key_exists($category, CourseCategoryRepository::CATEGORIES)) {
            abort(404);
        }
    }

    /** Same slug <-> ProgramCategory::key mapping as CourseCategoryRepository
     *  (private there), kept here instead of calling its own courseDetailsUrl()
     *  since that hardcodes the student-facing route name. */
    private function courseDetailsUrl(Program $program): string
    {
        $slug = array_search($program->category?->key, [
            'homeschooling'    => 'homeschooling',
            'academics-boost'  => 'academics_boost',
            'beyond-academics' => 'beyond_academics',
            'beyond-screens'   => 'beyond_screens',
        ], true);

        if ($slug === false) {
            return route('parent-panel-course.index');
        }

        return route('parent-panel-course.course-details', $slug) . '?program=' . $program->id;
    }

    public function index()
    {
        $children = $this->children();
        $student  = $this->selectedStudent($children);

        $data['students'] = $children;
        $data['student']  = $student;
        $data['byCategory'] = collect();

        if ($student) {
            $programs = $student->programs()->active()->with('category')->orderBy('sort_order')->get();
            $data['byCategory'] = $programs->map(fn ($program) => [
                'program'  => $program,
                'category' => $program->category?->name ?? 'Uncategorized',
                'url'      => $this->courseDetailsUrl($program),
            ])->groupBy('category');
        }

        $data['title'] = 'Course Details';

        return view('parent-panel.course-category.index', compact('data'));
    }

    /** Shared by both child-pickers (Course Details' and Weekly Report's) -
     *  redirect_to only ever selects between two fixed named routes, never
     *  a raw URL, so this can't be turned into an open redirect no matter
     *  what's posted. */
    public function search(Request $request)
    {
        Session::put('student_id', (int) $request->student);

        $target = $request->input('redirect_to') === 'weekly-report'
            ? route('parent-panel-course.weekly-report')
            : route('parent-panel-course.index');

        return redirect($target);
    }

    public function courseDetails(Request $request, string $category)
    {
        $this->assertCategory($category);

        $student   = $this->selectedStudent($this->children());
        $programId = (int) $request->query('program') ?: null;

        $result = $student
            ? $this->repo->courseDetailsData($student, $category, $programId)
            : ['programs' => collect(), 'selectedProgram' => null, 'progress' => null];

        $selectedProgram = $result['selectedProgram'];

        $data['student']         = $student;
        $data['categorySlug']    = $category;
        $data['categoryTitle']   = CourseCategoryRepository::CATEGORIES[$category];
        $data['courseOptions']   = $result['programs'];
        $data['selectedProgram'] = $selectedProgram;
        $data['progress']        = $result['progress'];
        // The already-loaded 'programClasses' relation is Approved-only and
        // sort_order ascending (see courseDetailsData()), so its last entry
        // is the most recently released lesson - "where the child is" in
        // the absence of any per-student lesson-viewed tracking. Calling
        // programClasses() fresh (not the loaded property) re-queries with
        // no Approved filter, giving the course's TRUE total lesson count
        // (including ones not released yet) for the "X of Y" coverage line.
        $data['currentLesson']   = $selectedProgram ? $selectedProgram->programClasses->last() : null;
        $data['releasedLessons'] = $selectedProgram ? $selectedProgram->programClasses->count() : 0;
        $data['totalLessons']    = $selectedProgram ? $selectedProgram->programClasses()->count() : 0;
        $data['title']           = $data['categoryTitle'] . ' — Course Details';

        return view('parent-panel.course-category.course-details', compact('data'));
    }

    public function weeklyReport()
    {
        $student = $this->selectedStudent($this->children());

        $data['students'] = $this->children();
        $data['student']  = $student;
        $data['report']   = $student ? $this->repo->parentWeeklyReportData($student) : null;
        $data['title']    = 'Progress & Report';

        return view('parent-panel.course-category.weekly-report', compact('data'));
    }

    /** Learning Hub > Overview - the same catalog browse the student-facing
     *  Learning Hub has (CourseCategoryController@learningHubOverview there):
     *  every active course across all 4 categories, not gated to enrollment,
     *  so it doesn't need a selected child at all. */
    public function learningHubOverview(Request $request)
    {
        $categories = ProgramCategory::whereIn('key', ['homeschooling', 'academics_boost', 'beyond_academics', 'beyond_screens'])
            ->orderBy('sort_order')->get()->keyBy('key');

        $selectedKey = $request->query('category');
        $selected    = $selectedKey ? $categories->get($selectedKey) : null;

        $data['categories']       = $categories;
        $data['selectedKey']      = $selected ? $selectedKey : null;
        $data['selectedCategory'] = $selected;
        $data['programs']         = Program::active()
            ->when($selected, fn ($q) => $q->where('program_category_id', $selected->id))
            ->when(!$selected, fn ($q) => $q->whereIn('program_category_id', $categories->pluck('id')))
            ->with(['upload', 'category'])
            ->orderBy('sort_order')
            ->get();

        $data['title'] = 'Learning Hub — Overview';

        return view('parent-panel.course-category.learning-hub-overview', compact('data'));
    }
}
