<?php

namespace App\Http\Controllers\Homeschooling;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use App\Repositories\Homework\HomeworkRepository;
use App\Repositories\WebsiteSetup\ProgramClassMarkRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Split into 3 pages (Overview / Course Details / Progress & Report)
 *  rather than one page with 3 anchor sections. */
class OverviewController extends Controller
{
    private $homeworkRepo;
    private $markRepo;

    public function __construct(HomeworkRepository $homeworkRepo, ProgramClassMarkRepository $markRepo)
    {
        $this->homeworkRepo = $homeworkRepo;
        $this->markRepo     = $markRepo;
    }

    /** Was Super Admin only - same fix already applied to CoreAcademics/
     *  BeyondAcademics\OverviewController: a teacher actually assigned
     *  (Program::teachers()) to a program under Homeschooling, or a
     *  Coordinator/"Head" approver reviewing that teacher's submissions,
     *  needs this too - the Teacher Zone > Courses hub's "Open Course"
     *  button links straight here (ProgramClassRepository::
     *  courseDetailsUrl()) regardless of role, so a hard admin-only guard
     *  just 403'd every teacher who clicked it. Folded into
     *  scopedProgramIds() itself so every caller gets the check for free. */
    private function scopedProgramIds(): ?array
    {
        $user = Auth::user();
        $isAdmin       = $user && (int) $user->role_id === 1;
        $isTeacher     = !$isAdmin && teachesInCategory('Homeschooling');
        $isCoordinator = !$isAdmin && hasPermission('class_content_coordinator_review');
        $isApprover    = !$isAdmin && hasPermission('class_content_approve');

        if (!$isAdmin && !$isTeacher && !$isCoordinator && !$isApprover) {
            abort(403, ___('alert.You are not authorized to access this page'));
        }

        if ($isAdmin || $isApprover) {
            return null;
        }

        $idSet = [];
        if ($isTeacher) {
            $staff = $user->staff;
            $idSet = array_merge($idSet, $staff ? $staff->programs()->pluck('programs.id')->all() : []);
        }
        if ($isCoordinator) {
            $coordinateeIds = $user->staff?->coordinatees->pluck('id')->all() ?? [];
            if ($coordinateeIds) {
                $idSet = array_merge($idSet, DB::table('staff_program_enrollments')
                    ->whereIn('staff_id', $coordinateeIds)
                    ->pluck('program_id')
                    ->all());
            }
        }

        return array_values(array_unique($idSet));
    }

    /** Same category record the public Our Programs page reads for its
     *  own banner - one place (Website Setup > Course Catalogue > Program
     *  Category > Edit) to set tagline/title/subtitle/image for this
     *  category everywhere it's shown. Matched by the category's stable
     *  `key`, not its editable `name` - see teachesInCategory()'s own
     *  comment; this category has since been renamed to "Online /
     *  Homeschooling" without breaking this lookup. */
    private function category(): ?ProgramCategory
    {
        return ProgramCategory::where('key', 'homeschooling')->with('upload')->first();
    }

    /** Not scoped to active() - an authorized viewer should still find a
     *  course here, in this dropdown, while it's "Coming Soon" and not yet
     *  launched to students, not only once it goes live. (Featured Courses
     *  above, the public-style catalog, stays active()-only on purpose.) */
    private function courseOptions(?ProgramCategory $category)
    {
        $scopedIds = $this->scopedProgramIds();
        return Program::query()
            ->when($category, fn ($q) => $q->where('program_category_id', $category->id))
            ->when($scopedIds !== null, fn ($q) => $q->whereIn('id', $scopedIds))
            ->orderBy('sort_order')
            ->get(['id', 'title']);
    }

    public function overview()
    {
        // Still runs the page's own admin/teacher/coordinator/approver gate
        // (aborts 403 otherwise) - its scoped id list just isn't applied
        // below anymore.
        $this->scopedProgramIds();
        $category = $this->category();
        $data['category'] = $category;

        /** Scoped to the "Homeschooling" category - the full online
         *  school programme, not the Beyond Academics skills catalogue. */
        $data['featured'] = Program::active()
            ->when($category, fn ($q) => $q->where('program_category_id', $category->id))
            ->orderBy('sort_order')
            ->with('upload')
            ->take(8)
            ->get();

        $data['title'] = 'Homeschooling — Overview';

        return view('homeschooling.overview', compact('data'));
    }

    public function courseDetails(Request $request)
    {
        $category = $this->category();

        $data['courseOptions'] = $this->courseOptions($category);

        $selectedId     = (int) $request->query('program');
        $selectedOption = $data['courseOptions']->firstWhere('id', $selectedId) ?? $data['courseOptions']->first();

        $data['selectedProgram'] = $selectedOption
            ? Program::with(['teachers', 'students', 'programClasses.materials', 'programClasses.activities', 'programClasses.outcomes', 'programClasses.marks', 'units.modules', 'units.materials', 'units.modules.materials', 'liveClasses'])->find($selectedOption->id)
            : null;

        $data['contentModules'] = $data['selectedProgram'] ? $data['selectedProgram']->contentModules() : collect();

        $allHomeworks = $data['contentModules']->flatMap(fn ($m) => $m->lessons)->flatMap(fn ($l) => $l->homeworks);
        $data['homeworkStats'] = $allHomeworks->isNotEmpty()
            ? $this->homeworkRepo->getSubmissionStatsForHomeworks($allHomeworks)
            : [];

        $data['title'] = 'Homeschooling — Course Details';

        return view('homeschooling.course-details', compact('data'));
    }

    public function progressReport(Request $request)
    {
        $category = $this->category();

        $data['courseOptions'] = $this->courseOptions($category);

        $selectedId     = (int) $request->query('program');
        $selectedOption = $data['courseOptions']->firstWhere('id', $selectedId) ?? $data['courseOptions']->first();

        $data['selectedProgram'] = $selectedOption
            ? Program::with(['students', 'programClasses.marks'])->find($selectedOption->id)
            : null;

        $data['progress'] = $data['selectedProgram'] ? $this->markRepo->progressForProgram($data['selectedProgram']) : null;

        $data['title'] = 'Homeschooling — Progress & Report';

        return view('homeschooling.progress-report', compact('data'));
    }
}
