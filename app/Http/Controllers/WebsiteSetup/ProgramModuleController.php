<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\ProgramModule;
use App\Models\WebsiteSetup\ProgramUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A Unit's Modules - see ProgramUnitController for the parent screen this
 *  is managed from. Admin-only, same reasoning as that controller. */
class ProgramModuleController extends Controller
{
    private function requireAdmin(): void
    {
        if ((int) (Auth::user()->role_id ?? 0) !== 1) {
            abort(403, 'Only an admin can organise units and modules.');
        }
    }

    public function store(Request $request, $unitId)
    {
        $this->requireAdmin();

        $unit = ProgramUnit::findOrFail($unitId);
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
        $this->requireAdmin();

        $module = ProgramModule::with('unit')->findOrFail($id);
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
        $this->requireAdmin();

        $module = ProgramModule::with('unit')->findOrFail($id);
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
