<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Repositories\WebsiteSetup\ProgramClassMarkRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** "Progress Reports" - Category -> Course -> Task type -> Student filter,
 *  same filter-then-Deploy, full-reload pattern as
 *  ProgramClassGradingController (no AJAX, nothing new to wire up),
 *  scoped to an Admin (sees every course) or a teacher (sees only theirs).
 *  Judges a student only against their own earlier scores, never a
 *  classmate - see ProgramClassMarkRepository::progressReport(). */
class ProgramProgressController extends Controller
{
    private ProgramClassMarkRepository $repo;

    public function __construct(ProgramClassMarkRepository $repo)
    {
        $this->repo = $repo;
    }

    public function index(Request $request)
    {
        $user    = Auth::user();
        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        $staffId = $user->staff->id ?? null;

        $programsQuery = Program::active()->with('category')->orderBy('sort_order');
        if (!$isAdmin) {
            $programsQuery->when($staffId, fn ($q) => $q->whereHas('teachers', fn ($t) => $t->where('staff.id', $staffId)), fn ($q) => $q->whereRaw('1 = 0'));
        }
        $programs = $programsQuery->get(['id', 'title', 'program_category_id']);

        $categories = $programs->pluck('category')->filter()->unique('id')->sortBy('name')->values();

        $categoryId = (int) $request->query('category') ?: null;
        $programId  = (int) $request->query('program') ?: null;
        $taskType   = $request->query('task_type') ?: null;
        $studentId  = (int) $request->query('student') ?: null;

        $courseOptions = $categoryId ? $programs->where('program_category_id', $categoryId)->values() : $programs;

        $selectedProgram = $programId ? $programs->firstWhere('id', $programId) : null;
        // A course outside the chosen category, or outside what this
        // viewer can see at all, is treated as if nothing was picked.
        if ($selectedProgram && $categoryId && (int) $selectedProgram->program_category_id !== $categoryId) {
            $selectedProgram = null;
        }

        $report             = null;
        $studentsForProgram = collect();

        if ($selectedProgram) {
            $programModel = Program::with('students')->find($selectedProgram->id);
            if ($programModel) {
                $studentsForProgram = $programModel->students->map(fn ($s) => ['id' => $s->id, 'name' => $s->full_name])->values();
                $onlyStudent        = $studentId ? $programModel->students->firstWhere('id', $studentId) : null;
                $report             = $this->repo->progressReport($programModel, $onlyStudent, $taskType);
            }
        }

        $data = [
            'title'              => 'Progress Reports',
            'categories'         => $categories,
            'courseOptions'      => $courseOptions,
            'categoryId'         => $categoryId,
            'programId'          => $selectedProgram->id ?? null,
            'selectedProgram'    => $selectedProgram,
            'taskType'           => $taskType,
            'studentId'          => $studentId,
            'studentsForProgram' => $studentsForProgram,
            'report'             => $report,
        ];

        return view('program-class.progress', compact('data'));
    }
}
