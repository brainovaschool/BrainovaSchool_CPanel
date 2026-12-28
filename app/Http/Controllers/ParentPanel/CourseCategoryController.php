<?php

namespace App\Http\Controllers\ParentPanel;

use App\Http\Controllers\Controller;
use App\Models\StudentInfo\ParentGuardian;
use App\Models\StudentInfo\Student;
use App\Models\WebsiteSetup\Program;
use App\Repositories\StudentPanel\CourseCategoryRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/** The same Course Details page a student sees for their own enrolled
 *  courses (App\Http\Controllers\StudentPanel\CourseCategoryController) -
 *  reuses its repository and its blade partials (@include'd with
 *  ['readOnly' => true], see student-panel.course-category.
 *  _course-details-block) so a parent sees the exact same Resources
 *  list/scores/submission status, just without any Download link or
 *  submit-work form - a parent can look, not act for their child. Same
 *  "pick a child" session-remembered pattern as ParentPanel's Class
 *  Content/Homework pages (see ClassContentController). */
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

    public function search(Request $request)
    {
        Session::put('student_id', (int) $request->student);

        return redirect()->route('parent-panel-course.index');
    }

    public function courseDetails(Request $request, string $category)
    {
        $this->assertCategory($category);

        $student   = $this->selectedStudent($this->children());
        $programId = (int) $request->query('program') ?: null;

        $result = $student
            ? $this->repo->courseDetailsData($student, $category, $programId)
            : ['programs' => collect(), 'selectedProgram' => null, 'progress' => null];

        $data['categorySlug']    = $category;
        $data['categoryTitle']   = CourseCategoryRepository::CATEGORIES[$category];
        $data['courseOptions']   = $result['programs'];
        $data['selectedProgram'] = $result['selectedProgram'];
        $data['progress']        = $result['progress'];
        $data['title']           = $data['categoryTitle'] . ' — Course Details';

        return view('parent-panel.course-category.course-details', compact('data'));
    }

    /** Course Details' own Resources preview button - re-derives the
     *  SELECTED CHILD's enrollment from the database on every call, same
     *  as the student-facing version does for the logged-in student (see
     *  CourseCategoryRepository::materialPreviewData()) - a parent has no
     *  Student record of their own to check instead. */
    public function materialPreviewUrl($material)
    {
        $student = $this->selectedStudent($this->children());
        if (!$student) {
            return response()->json(['type' => 'denied']);
        }

        return response()->json($this->repo->materialPreviewData($student, (int) $material));
    }
}
