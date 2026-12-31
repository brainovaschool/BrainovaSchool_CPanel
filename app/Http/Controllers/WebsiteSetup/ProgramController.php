<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Http\Requests\WebsiteSetup\Program\ProgramRequest;
use App\Models\Academic\Classes;
use App\Models\Academic\Section;
use App\Models\Academic\Subject;
use App\Models\Role;
use App\Models\Staff\Staff;
use App\Models\StudentInfo\Student;
use App\Models\WebsiteSetup\ProgramFocus;
use App\Repositories\WebsiteSetup\ProgramCategoryRepository;
use App\Repositories\WebsiteSetup\ProgramRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ProgramController extends Controller
{
    private $repo;
    private $categoryRepo;

    public function __construct(ProgramRepository $repo, ProgramCategoryRepository $categoryRepo)
    {
        if (!Schema::hasTable('settings') && !Schema::hasTable('users')) {
            abort(400);
        }
        $this->repo         = $repo;
        $this->categoryRepo = $categoryRepo;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['category', 'focus_area', 'class', 'section', 'subject']);

        $data['programs']  = $this->repo->getAll($filters);
        $data['categories'] = $this->categoryRepo->all();
        $data['focuses']    = $this->focusOptions();
        $data['classesList'] = $this->classesOptions();
        $data['sections']   = Section::active()->orderBy('name')->get();
        $data['subjects']   = Subject::active()->orderBy('name')->get();
        $data['title']    = ___('settings.programs');
        return view('website-setup.program.index', compact('data'));
    }

    public function create()
    {
        $data['categories'] = $this->categoryRepo->all();
        $data['focuses']    = $this->focusOptions();
        $data['teachers']   = $this->teacherOptions();
        $data['students']   = $this->studentOptions();
        $data['classesList'] = $this->classesOptions();
        $data['title']      = ___('settings.add_program');
        return view('website-setup.program.create', compact('data'));
    }

    public function store(ProgramRequest $request)
    {
        $result = $this->repo->store($request);
        if ($result['status']) {
            return redirect()->route('program.index')->with('success', $result['message']);
        }
        return back()->withInput()->with('danger', $result['message']);
    }

    public function edit($id)
    {
        $data['program'] = $this->repo->show($id);
        if (!$data['program']) {
            return redirect()->route('program.index')->with('danger', ___('alert.not_found'));
        }
        $data['categories'] = $this->categoryRepo->all();
        $data['focuses']    = $this->focusOptions();
        $data['teachers']   = $this->teacherOptions();
        $data['students']   = $this->studentOptions();
        $data['classesList'] = $this->classesOptions();
        $data['title']      = ___('settings.edit_program');
        return view('website-setup.program.edit', compact('data'));
    }

    public function update(ProgramRequest $request, $id)
    {
        $result = $this->repo->update($request, $id);
        if ($result['status']) {
            return redirect()->route('program.index')->with('success', $result['message']);
        }
        return back()->withInput()->with('danger', $result['message']);
    }

    /** See ProgramRepository::importInfoCsv() for exactly which fields a
     *  course-info CSV can fill in, and why some are deliberately left out. */
    public function importInfo(Request $request, $id)
    {
        $request->validate([
            'info_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $result = $this->repo->importInfoCsv($request->file('info_file'), $id);

        return redirect()->route('program.edit', $id)->with($result['status'] ? 'success' : 'danger', $result['message']);
    }

    public function downloadInfoSample()
    {
        return response()->download(public_path('Program_Info_Template.csv'), 'Program_Info_Template.csv', ['Content-Type' => 'text/csv']);
    }

    public function delete($id)
    {
        $result = $this->repo->destroy($id);
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.deleted'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    public function bulkDelete(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        if (empty($ids)) {
            return response()->json([___('alert.select_at_least_one_row'), 'warning', ___('alert.attention'), ___('alert.OK')]);
        }
        $result = $this->repo->bulkDestroy($ids);
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.deleted'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    public function bulkStatus(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        if (empty($ids)) {
            return response()->json([___('alert.select_at_least_one_row'), 'warning', ___('alert.attention'), ___('alert.OK')]);
        }
        $result = $this->repo->bulkStatus($ids, (int) $request->input('status', 1));
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.updated'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    /** Same "select several rows, apply one thing to all of them" idea as
     *  bulkStatus()/bulkDelete() above, but for every Resource across the
     *  selected courses' lessons/modules/units at once - see
     *  ProgramRepository::bulkResourceVisibility(). Called from the
     *  Programs list page's own extra bulk-action row (see
     *  website-setup.program.index), separate from the shared
     *  bulk-actions-bar partial since no other list page has this. */
    public function bulkResourceVisibility(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        if (empty($ids)) {
            return response()->json([___('alert.select_at_least_one_row'), 'warning', ___('alert.attention'), ___('alert.OK')]);
        }

        $request->validate([
            'field' => 'required|in:students,staff,download,download_staff',
            'value' => 'required|boolean',
        ]);

        $result = $this->repo->bulkResourceVisibility($ids, $request->field, $request->boolean('value'));
        if ($result['status']) {
            return response()->json([$result['message'], 'success', ___('alert.updated'), ___('alert.OK')]);
        }
        return response()->json([$result['message'], 'error', ___('alert.oops'), ___('alert.OK')]);
    }

    /** Focus areas grouped by category id, for the dependent dropdown. */
    private function focusOptions()
    {
        return ProgramFocus::with('category')
            ->orderBy('program_category_id')->orderBy('sort_order')->orderBy('name')
            ->get();
    }

    /** Same "is a teaching staff member" signal used everywhere else in
     *  the app (class_content_create permission), not a hardcoded role_id. */
    private function teacherOptions()
    {
        $roleIds = Role::whereJsonContains('permissions', 'class_content_create')->pluck('id');
        return Staff::active()->whereIn('role_id', $roleIds)->orderBy('first_name')->get();
    }

    private function studentOptions()
    {
        return Student::active()->orderBy('first_name')->get();
    }

    /** For the optional "Link to Class Content" fields - Section and
     *  Subject are loaded client-side via the same AJAX endpoints the
     *  Homework form already uses (homework.ajax.sections-by-class /
     *  subjects-by-section), so only the Class list needs to come from
     *  here. */
    private function classesOptions()
    {
        return Classes::active()->orderBy('name')->get();
    }
}
