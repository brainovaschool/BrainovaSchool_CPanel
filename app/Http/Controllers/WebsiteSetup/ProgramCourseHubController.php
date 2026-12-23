<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramClass;
use App\Repositories\WebsiteSetup\ProgramClassRepository;
use Illuminate\Support\Facades\Auth;

/** "Courses" - the Teacher Zone front door for Program-based courses
 *  (Academic Booster, Beyond Academics, Beyond Screens...), the same role
 *  Class Content's own sidebar entry plays for the school: one place to
 *  jump into a course's Course Details (lessons/resources/review - the
 *  page a teacher already knows), its Grading, or its Progress Reports,
 *  without first finding that course under the right public category
 *  page. The primary action is Course Details, not Units & Modules
 *  (the raw lesson/quiz/project builder) - Course Details already links
 *  to Units & Modules itself ("Manage lessons") for when a teacher
 *  genuinely needs that, so it isn't duplicated as its own button here;
 *  putting it first made this card feel like an admin tool instead of
 *  the page teachers already use day to day. Nothing here is new data -
 *  every number and link reuses what ProgramClassGradingController/
 *  ProgramProgressController/ProgramClassRepository::courseDetailsUrl()
 *  already built. */
class ProgramCourseHubController extends Controller
{
    private ProgramClassRepository $repo;

    public function __construct(ProgramClassRepository $repo)
    {
        $this->repo = $repo;
    }

    public function index()
    {
        $user    = Auth::user();
        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        $staffId = $user->staff->id ?? null;

        // Not scoped to active() - a teacher assigned to a course should
        // still find it here while it's "Coming Soon" and not yet launched
        // to students, not only once it goes live.
        $programsQuery = Program::with('category')->withCount('students')->orderBy('sort_order');
        if (!$isAdmin) {
            $programsQuery->when($staffId, fn ($q) => $q->whereHas('teachers', fn ($t) => $t->where('staff.id', $staffId)), fn ($q) => $q->whereRaw('1 = 0'));
        }
        $programs = $programsQuery->get();

        $lessonCounts   = ProgramClass::whereIn('program_id', $programs->pluck('id'))
            ->selectRaw('program_id, count(*) as total, sum(review_status != ? ) as pending', [ProgramClass::APPROVED])
            ->groupBy('program_id')
            ->get()
            ->keyBy('program_id');

        $courses = $programs->map(function ($program) use ($lessonCounts) {
            $counts = $lessonCounts->get($program->id);

            return [
                'program'       => $program,
                'category'      => $program->category?->name ?? 'Uncategorized',
                'lessonCount'   => (int) ($counts->total ?? 0),
                'pendingCount'  => (int) ($counts->pending ?? 0),
                'studentCount'  => (int) $program->students_count,
                'gradingUrl'    => route('program-class-grading.index', ['program' => $program->id]),
                'progressUrl'   => route('program-class-progress.index', ['program' => $program->id]),
                'courseDetailsUrl' => $this->repo->courseDetailsUrl($program),
            ];
        });

        $data['title']       = 'Courses';
        $data['byCategory']  = $courses->groupBy('category');

        return view('program-class.courses.index', compact('data'));
    }
}
