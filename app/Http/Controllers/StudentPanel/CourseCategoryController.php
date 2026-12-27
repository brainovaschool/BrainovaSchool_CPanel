<?php

namespace App\Http\Controllers\StudentPanel;

use App\Http\Controllers\Controller;
use App\Repositories\StudentPanel\CourseCategoryRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** One controller for all 4 categories (Homeschooling, Academics Boost,
 *  Beyond Academics, Beyond Screens) rather than 4 near-identical ones -
 *  the admin side duplicates per category because each of those pages
 *  existed before this feature and evolved independently; these are
 *  brand new, so there's nothing to avoid consolidating. Split into 3
 *  actions/pages (Overview / Course Details / Progress & Report), same
 *  split the admin/teacher side uses, rather than 1 page with 3 anchors. */
class CourseCategoryController extends Controller
{
    private $repo;

    public function __construct(CourseCategoryRepository $repo)
    {
        $this->repo = $repo;
    }

    private function assertCategory(string $category): void
    {
        if (!array_key_exists($category, CourseCategoryRepository::CATEGORIES)) {
            abort(404);
        }
    }

    /** Learning Hub > Overview - the same catalog-browse page the admin/
     *  teacher side has (LearningHubOverviewController), scoped identically
     *  (every active Program across all 4 categories, bulleted by
     *  category) since this isn't limited to what the student is enrolled
     *  in - same as each category's own existing "Featured Courses"
     *  section above, which is unscoped for the same reason. */
    public function learningHubOverview(Request $request)
    {
        $categories = \App\Models\WebsiteSetup\ProgramCategory::whereIn('key', ['homeschooling', 'academics_boost', 'beyond_academics', 'beyond_screens'])
            ->orderBy('sort_order')->get()->keyBy('key');

        $selectedKey = $request->query('category');
        $selected    = $selectedKey ? $categories->get($selectedKey) : null;

        $data['categories']       = $categories;
        $data['selectedKey']      = $selected ? $selectedKey : null;
        $data['selectedCategory'] = $selected;
        $data['programs']         = \App\Models\WebsiteSetup\Program::active()
            ->when($selected, fn ($q) => $q->where('program_category_id', $selected->id))
            ->when(!$selected, fn ($q) => $q->whereIn('program_category_id', $categories->pluck('id')))
            ->with(['upload', 'category'])
            ->orderBy('sort_order')
            ->get();

        $data['title'] = 'Learning Hub — Overview';

        return view('student-panel.course-category.learning-hub-overview', compact('data'));
    }

    /** Learning Hub > Courses - the student-facing counterpart to the
     *  admin/teacher Learning Hub > Courses page (ProgramCourseHubController):
     *  every course this student is actively enrolled in (any category),
     *  one place to jump into its Course Details or Progress & Report,
     *  instead of needing that category's own sidebar section. */
    public function learningHubCourses()
    {
        $student  = Auth::user()->student;
        $programs = $student
            ? $student->programs()->active()->with('category')->orderBy('sort_order')->get()
            : collect();

        $courses = $programs->map(function ($program) {
            return [
                'program'          => $program,
                'category'         => $program->category?->name ?? 'Uncategorized',
                'courseDetailsUrl' => $this->repo->courseDetailsUrl($program),
                'progressUrl'      => $this->repo->progressReportUrl($program),
            ];
        });

        $data['title']      = 'Learning Hub — Courses';
        $data['byCategory'] = $courses->groupBy('category');

        return view('student-panel.course-category.learning-hub-courses', compact('data'));
    }

    /** Learning Hub > Progress & Report sidebar link - there's no single
     *  cross-category report page (each category's own progress-report
     *  route needs one Program), so this just jumps straight to the
     *  first course this student is enrolled in, same page the "Progress
     *  & Report" button on their own Courses page opens for it. Picking
     *  a different enrolled course from there still works exactly as
     *  before - this only gives the sidebar somewhere sensible to land
     *  on first, instead of making a student open Courses every time. */
    public function learningHubProgress()
    {
        $student = Auth::user()->student;
        $program = $student
            ? $student->programs()->active()->orderBy('sort_order')->first()
            : null;

        if (!$program) {
            return redirect()->route('student-panel-course.learning-hub-courses');
        }

        return redirect($this->repo->progressReportUrl($program));
    }

    public function overview(string $category)
    {
        $this->assertCategory($category);

        $result = $this->repo->overviewData($category);

        $data['categorySlug']  = $category;
        $data['categoryTitle'] = CourseCategoryRepository::CATEGORIES[$category];
        $data['category']      = $result['category'];
        $data['featured']      = $result['featured'];
        $data['title']         = $data['categoryTitle'];

        return view('student-panel.course-category.overview', compact('data'));
    }

    public function courseDetails(Request $request, string $category)
    {
        $this->assertCategory($category);

        $student   = Auth::user()->student;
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

        return view('student-panel.course-category.course-details', compact('data'));
    }

    /** Course Details' own Resources preview button - see
     *  CourseCategoryRepository::materialPreviewData() for the enrollment
     *  check this re-derives on every call rather than trusting whatever
     *  the page happened to render. */
    public function materialPreviewUrl($material)
    {
        $student = Auth::user()->student;
        if (!$student) {
            return response()->json(['type' => 'denied']);
        }

        return response()->json($this->repo->materialPreviewData($student, (int) $material));
    }

    public function progressReport(Request $request, string $category)
    {
        $this->assertCategory($category);

        $student      = Auth::user()->student;
        $programParam = $request->query('program');
        $all          = $programParam === 'all';
        $programId    = (!$all && $programParam) ? (int) $programParam : null;

        $result = $student
            ? $this->repo->progressReportData($student, $category, $programId, $all)
            : ['programs' => collect(), 'selectedProgram' => null, 'progress' => null, 'allMode' => false, 'courseBlocks' => []];

        $data['categorySlug']       = $category;
        $data['categoryTitle']      = CourseCategoryRepository::CATEGORIES[$category];
        $data['courseOptions']      = $result['programs'];
        $data['selectedProgram']    = $result['selectedProgram'];
        $data['selectedProgramParam'] = $all ? 'all' : $programId;
        $data['progress']           = $result['progress'];
        $data['allMode']            = $result['allMode'];
        $data['courseBlocks']       = $result['courseBlocks'];
        $data['title']              = $data['categoryTitle'] . ' — Progress & Report';

        return view('student-panel.course-category.progress-report', compact('data'));
    }

    public function submit(Request $request)
    {
        $student = Auth::user()->student;
        if (!$student) {
            return back()->with('danger', "This isn't available to you.");
        }

        $request->validate([
            'program_class_id' => 'required|integer',
            // Either one of the 4 fixed types, or 'material_{id}' - a
            // teacher-made-gradable Material (see ProgramClass::
            // gradableItems()/ProgramClassMaterial::isGradable()); the
            // repository re-checks this against the lesson's own real
            // gradable items either way, so a tampered id just 404s there.
            'assessment_type'  => ['required', 'string', function ($attr, $value, $fail) {
                if (!in_array($value, ['quiz', 'project', 'worksheet', 'assignment'], true) && !preg_match('/^material_\d+$/', $value)) {
                    $fail('Invalid assessment type.');
                }
            }],
            'link_url'         => 'nullable|string|max:500',
            'file'             => 'nullable|file|max:51200',
            // Only a 'material_{id}' submission can have several - see
            // ProgramClassMarkRepository::submitForStudent().
            'files'            => 'nullable|array|max:5',
            'files.*'          => 'file|max:51200',
            'note'             => 'nullable|string|max:1000',
            'category'         => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys(CourseCategoryRepository::CATEGORIES))],
            'program_id'       => 'required|integer',
        ]);

        $result = $this->repo->submit($student, $request);

        $redirectUrl = route('student-panel-course.course-details', $request->input('category')) . '?program=' . $request->input('program_id');

        return redirect($redirectUrl)->with($result['status'] ? 'success' : 'danger', $result['message']);
    }
}
