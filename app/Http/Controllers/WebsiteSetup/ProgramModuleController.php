<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\ProgramModule;
use App\Models\WebsiteSetup\ProgramUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A Unit's Modules - see ProgramUnitController for the parent screen this
 *  is managed from, and its authorizeProgram() for the teacher-or-admin rule
 *  used here too (named that, not authorize(), to avoid colliding with the
 *  base Controller's own public authorize() from AuthorizesRequests). */
class ProgramModuleController extends Controller
{
    private function authorizeProgram(\App\Models\WebsiteSetup\Program $program): void
    {
        $user = Auth::user();
        if ($user && (int) $user->role_id !== 1) {
            $staffId = $user->staff->id ?? null;
            if (!$staffId || !$program->teachers()->where('staff.id', $staffId)->exists()) {
                abort(403, "You're not assigned to teach this program.");
            }
        }
    }

    public function store(Request $request, $unitId)
    {
        $unit = ProgramUnit::with('program')->findOrFail($unitId);
        $this->authorizeProgram($unit->program);
        $this->validateModule($request);

        $unit->modules()->create([
            'title'       => $request->title,
            'description' => $request->description ?: null,
            'sort_order'  => (int) ($request->sort_order ?? 0),
        ]);

        return redirect()->route('program-unit.index', $unit->program_id)->with('success', 'Module added.');
    }

    public function update(Request $request, $id)
    {
        $module = ProgramModule::with('unit.program')->findOrFail($id);
        $this->authorizeProgram($module->unit->program);
        $this->validateModule($request);

        $module->update([
            'title'       => $request->title,
            'description' => $request->description ?: null,
            'sort_order'  => (int) ($request->sort_order ?? 0),
        ]);

        return redirect()->route('program-unit.index', $module->unit->program_id)->with('success', 'Module updated.');
    }

    public function destroy($id)
    {
        $module = ProgramModule::with('unit.program')->findOrFail($id);
        $this->authorizeProgram($module->unit->program);
        $programId = $module->unit->program_id;
        // Lessons in this module simply fall back to flat (program_module_id
        // nulls via the FK's nullOnDelete) - they are never deleted.
        $module->delete();

        return redirect()->route('program-unit.index', $programId)->with('success', 'Module deleted.');
    }

    private function validateModule(Request $request): void
    {
        $request->validate([
            'title'       => 'required|string|max:150',
            'description' => 'nullable|string|max:3000',
            'sort_order'  => 'nullable|integer|min:0',
        ]);
    }
}
