<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Lets an admin organise a Program Class course's lessons into real
 *  Units (and, inside each, Modules - see ProgramModuleController) instead
 *  of the flat list Program Class normally renders. One page per Program;
 *  nothing here is required - a program with no units keeps rendering
 *  exactly as it always has. Admin-only, same as the "Manage in Website
 *  Setup" link this screen is reached from. */
class ProgramUnitController extends Controller
{
    private function requireAdmin(): void
    {
        if ((int) (Auth::user()->role_id ?? 0) !== 1) {
            abort(403, 'Only an admin can organise units and modules.');
        }
    }

    public function index($programId)
    {
        $this->requireAdmin();

        $program = Program::with('units.modules')->find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }

        $data['program'] = $program;
        $data['title']   = 'Units & Modules — ' . $program->title;

        return view('program-class.units.index', compact('data'));
    }

    public function store(Request $request, $programId)
    {
        $this->requireAdmin();

        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }

        $this->validateUnit($request);

        $program->units()->create($this->unitFields($request));

        return redirect()->route('program-unit.index', $programId)->with('success', 'Unit added.');
    }

    public function update(Request $request, $id)
    {
        $this->requireAdmin();

        $unit = ProgramUnit::findOrFail($id);
        $this->validateUnit($request);
        $unit->update($this->unitFields($request));

        return redirect()->route('program-unit.index', $unit->program_id)->with('success', 'Unit updated.');
    }

    public function destroy($id)
    {
        $this->requireAdmin();

        $unit = ProgramUnit::findOrFail($id);
        $programId = $unit->program_id;
        // Lessons that belonged to this unit's modules simply fall back to
        // flat (program_module_id nulls via the FK's nullOnDelete) - nothing
        // about the lessons themselves is touched or deleted.
        $unit->delete();

        return redirect()->route('program-unit.index', $programId)->with('success', 'Unit deleted.');
    }

    private function validateUnit(Request $request): void
    {
        $request->validate([
            'title'                            => 'required|string|max:150',
            'description'                       => 'nullable|string|max:3000',
            'objectives'                         => 'nullable|string|max:3000',
            'outcomes'                           => 'nullable|string|max:4000',
            'keywords'                           => 'nullable|string|max:1000',
            'end_of_unit_project_title'          => 'nullable|string|max:150',
            'end_of_unit_project_description'    => 'nullable|string|max:3000',
            'end_of_unit_project_link_url'       => 'nullable|string|max:500',
            'sort_order'                         => 'nullable|integer|min:0',
        ]);
    }

    private function unitFields(Request $request): array
    {
        return [
            'title'                            => $request->title,
            'description'                       => $request->description ?: null,
            'objectives'                         => $request->objectives ?: null,
            'outcomes'                           => $this->linesToArray($request->outcomes),
            'keywords'                           => $this->linesToArray($request->keywords),
            'end_of_unit_project_title'          => $request->end_of_unit_project_title ?: null,
            'end_of_unit_project_description'    => $request->end_of_unit_project_description ?: null,
            'end_of_unit_project_link_url'       => $request->end_of_unit_project_link_url ?: null,
            'sort_order'                         => (int) ($request->sort_order ?? 0),
        ];
    }

    /** Textarea -> array: one item per non-empty line - same convention as
     *  ProgramRepository::linesToArray() for Overview/Highlights. */
    private function linesToArray($value): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $value);
        return array_values(array_filter(array_map('trim', $lines), 'strlen'));
    }
}
