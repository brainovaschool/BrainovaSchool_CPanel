<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramClass;
use App\Repositories\WebsiteSetup\ProgramClassRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Teacher authoring for a Program's classes - the newer, simpler
 *  alternative to Class Content for program-based courses: no Class/
 *  Section/Subject link needed, just "am I assigned to teach this
 *  program" (Program::teachers(), the same Teachers checklist Course
 *  Details already scopes by). Admin always passes, same bypass
 *  convention as ClassContentModuleController. */
class ProgramClassController extends Controller
{
    private $repo;

    public function __construct(ProgramClassRepository $repo)
    {
        $this->repo = $repo;
    }

    private function teacherStaffId(): ?int
    {
        $user = Auth::user();
        if ($user && (int) $user->role_id !== 1 && $user->staff) {
            return (int) $user->staff->id;
        }
        return null;
    }

    private function authorizeProgram(Program $program): void
    {
        $staffId = $this->teacherStaffId();
        if ($staffId === null) {
            return;
        }
        if (!$program->teachers()->where('staff.id', $staffId)->exists()) {
            abort(403, "You're not assigned to teach this program.");
        }
    }

    private function authorizeClass(ProgramClass $class, bool $forEdit = false): void
    {
        $staffId = $this->teacherStaffId();
        if ($staffId === null) {
            return;
        }
        if ((int) $class->created_by !== $staffId) {
            abort(403, "This isn't your lesson.");
        }
        if ($forEdit && !$class->isEditableByTeacher()) {
            abort(403, "This has already been submitted for review — you can't edit it until it's sent back to you.");
        }
    }

    /** A Teacher doesn't have program_update (Website Setup is admin-only),
     *  so sending them to program.edit after saving would 403. Everyone who
     *  can reach this controller at all can reach their category's own
     *  Overview -> Course Details, so that's where this sends them back to
     *  - Admin included, since it's just as valid a landing spot. */
    private function redirectToCourseDetails(Program $program)
    {
        return redirect($this->repo->courseDetailsUrl($program));
    }

    public function create($programId)
    {
        $program = Program::with('units.modules')->find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);
        $data['program'] = $program;
        $data['title']   = 'Add a Lesson — ' . $program->title;
        return view('program-class.create', compact('data'));
    }

    public function store(Request $request, $programId)
    {
        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);

        $this->validateRequest($request);

        $staffId = $this->teacherStaffId() ?? Auth::user()->staff?->id;
        $isAdmin = (int) (Auth::user()->role_id ?? 0) === 1;
        $result  = $this->repo->store($request, (int) $programId, $staffId !== null ? (int) $staffId : null, $isAdmin);

        if ($result['status']) {
            return $this->redirectToCourseDetails($program)->with('success', 'Lesson added.');
        }
        return back()->withInput()->with('danger', $result['message']);
    }

    /** Bulk-import a whole course's lessons (+ their materials) from one
     *  zip, instead of filling the single-lesson form over and over - see
     *  ProgramClassRepository::bulkStore() for the exact zip format. */
    public function bulkCreate($programId)
    {
        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);
        $data['program'] = $program;
        $data['title']   = 'Bulk Import Lessons — ' . $program->title;
        return view('program-class.bulk-create', compact('data'));
    }

    public function bulkStore(Request $request, $programId)
    {
        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);

        $request->validate([
            'zip_file' => 'required|file|mimes:zip|max:102400',
        ]);

        $staffId = $this->teacherStaffId() ?? Auth::user()->staff?->id;
        $isAdmin = (int) (Auth::user()->role_id ?? 0) === 1;
        $result  = $this->repo->bulkStore($request->file('zip_file'), (int) $programId, $staffId !== null ? (int) $staffId : null, $isAdmin);

        if ($result['status']) {
            return $this->redirectToCourseDetails($program)->with('success', $result['message']);
        }
        return back()->with('danger', $result['message']);
    }

    public function downloadBulkSample()
    {
        $path = public_path('samples/program-class-bulk-sample.zip');
        if (file_exists($path)) {
            return response()->download($path, 'program-class-bulk-sample.zip');
        }
        return redirect()->back()->with('danger', 'Sample file not found.');
    }

    public function edit($id)
    {
        $data['item'] = $this->repo->show($id);
        if (!$data['item']) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeClass($data['item'], true);
        $data['program'] = $data['item']->program->load('units.modules');
        $data['title']   = 'Edit Lesson';
        return view('program-class.edit', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $class = ProgramClass::find($id);
        if (!$class) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeClass($class, true);

        $this->validateRequest($request);

        $result = $this->repo->update($request, $id);
        if ($result['status']) {
            return $this->redirectToCourseDetails($class->program)->with('success', $result['message']);
        }
        return back()->withInput()->with('danger', $result['message']);
    }

    public function delete($id)
    {
        $class = ProgramClass::find($id);
        if (!$class) {
            return response()->json([___('alert.not_found'), 'error', ___('alert.oops'), ___('alert.OK')]);
        }
        $this->authorizeClass($class, true);

        $result = $this->repo->destroy($id);
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.deleted'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    public function submit($id)
    {
        $class = ProgramClass::find($id);
        if (!$class) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeClass($class, true);

        $result = $this->repo->submit((int) $id);

        return $this->redirectToCourseDetails($class->program)
            ->with($result['status'] ? 'success' : 'danger', $result['message']);
    }

    /** Reuses the exact same analytics view the Homework quiz uses
     *  (backend.homework.quiz_analytics) - see
     *  ProgramClassRepository::getQuizAnalytics() and QuizEngineService. */
    public function quizAnalytics($id)
    {
        $class = ProgramClass::with('program')->find($id);
        if (!$class) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        // Read-only, so this is the broader "admin, or any teacher
        // assigned to the program" rule Course Details itself uses - not
        // authorizeClass()'s "only this lesson's own creator" rule, which
        // would wrongly block a teacher previewing a quiz on a lesson an
        // admin imported for them (created_by is never set on those).
        $this->authorizeProgram($class->program);

        $data['analytics'] = $this->repo->getQuizAnalytics((int) $id);
        $data['analytics']['owner_type'] = 'program_class';
        $data['analytics']['back_url']   = route('program-class.edit', $id);
        $data['title'] = 'Quiz Analytics — ' . ($class->quiz_title ?: 'Quiz');

        return view('backend.homework.quiz_analytics', compact('data'));
    }

    /** Lets a teacher/admin download this quiz's current question set as a
     *  CSV - same Download affordance every other resource already has,
     *  and the same column order replaceQuestions() expects back, so it
     *  doubles as a starting point for re-uploading an edited version. See
     *  QuizEngineService::exportQuestionsCsv() - there's no original
     *  uploaded file kept anywhere, so this is rebuilt from the live rows
     *  each time rather than stored. */
    public function downloadQuizCsv($id)
    {
        $class = ProgramClass::with('program')->find($id);
        if (!$class) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($class->program);

        if (!$class->hasQuizQuestions()) {
            return redirect()->back()->with('danger', 'This quiz has no CSV question set to download.');
        }

        $csv = app(\App\Services\Quiz\QuizEngineService::class)
            ->exportQuestionsCsv(\App\Services\Quiz\QuizEngineService::OWNER_PROGRAM_CLASS, (int) $id);

        $filename = \Illuminate\Support\Str::slug($class->quiz_title ?: $class->title ?: 'quiz') . '-questions.csv';

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function validateRequest(Request $request): void
    {
        $request->validate([
            'title'       => 'required|string|max:150',
            'description' => 'nullable|string|max:3000',
            'video_url'   => 'nullable|string|max:500',
            'class_date'  => 'nullable|date',
            'sort_order'  => 'nullable|integer',
            'program_module_id' => 'nullable|exists:program_modules,id',
            'project_title'       => 'nullable|string|max:150',
            'project_description' => 'nullable|string|max:3000',
            'project_link_url'    => 'nullable|string|max:500',
            'project_max_marks'   => 'nullable|integer|min:0',
            'project_file'        => 'nullable|file|max:51200',
            'quiz_title'          => 'nullable|string|max:150',
            'quiz_description'    => 'nullable|string|max:3000',
            'quiz_link_url'       => 'nullable|string|max:500',
            'quiz_max_marks'      => 'nullable|integer|min:0',
            // Optional - a quiz can still just be a plain link, exactly as
            // today. Same mimes/size limit as Homework's own quiz upload.
            'bulk_questions_file' => 'nullable|file|mimes:csv,txt|max:5120',
            'worksheet_title'       => 'nullable|string|max:150',
            'worksheet_description' => 'nullable|string|max:3000',
            'worksheet_link_url'    => 'nullable|string|max:500',
            'worksheet_max_marks'   => 'nullable|integer|min:0',
            'worksheet_file'        => 'nullable|file|max:51200',
            'assignment_title'       => 'nullable|string|max:150',
            'assignment_description' => 'nullable|string|max:3000',
            'assignment_link_url'    => 'nullable|string|max:500',
            'assignment_max_marks'   => 'nullable|integer|min:0',
            'assignment_file'        => 'nullable|file|max:51200',
            'materials.file.*'    => 'nullable|file|max:51200',
            'activities.file.*'   => 'nullable|file|max:51200',
        ]);
    }
}
