<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramClass;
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

        $program = Program::with('units.modules.lessons')->find($programId);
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

    public function downloadSample()
    {
        $path = public_path('Curriculum_Template.csv');
        return response()->download($path, 'Curriculum_Template.csv', ['Content-Type' => 'text/csv']);
    }

    /** Bulk-creates/updates this program's whole Unit -> Module -> Lesson
     *  structure from one CSV (e.g. exported by a separate curriculum-design
     *  tool), instead of typing it in by hand through the forms above.
     *  Columns, by HEADER NAME (order doesn't matter, unknown columns are
     *  ignored): unit, module, lesson, class_number, objectives - the
     *  lesson-level columns this screen's own forms don't otherwise need a
     *  CSV for - plus OPTIONAL unit_description, unit_objectives,
     *  unit_outcomes, unit_keywords, unit_project_title,
     *  unit_project_description for the Unit-level fields, which a CSV like
     *  this normally has no other way to carry (repeat the same unit_*
     *  values on every row of that unit - only the first non-blank value
     *  seen for a given unit is used, so it doesn't matter if they're
     *  repeated on every row or only the unit's first).
     *
     *  Matches by TITLE to update in place rather than duplicate on a
     *  re-upload: a Unit by title within this program, a Module by title
     *  within that Unit, a Lesson by title within this program (so renaming
     *  a lesson's title in the CSV creates a new lesson rather than
     *  updating the old one - matching on anything fuzzier than an exact
     *  title risks silently overwriting the wrong lesson). Never deletes
     *  anything, and never touches a lesson's materials/quiz/marks - only
     *  title/description/sort_order/which Module it belongs to. */
    public function importCsv(Request $request, $programId)
    {
        $this->requireAdmin();

        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }

        $request->validate([
            'curriculum_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $handle = fopen($request->file('curriculum_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return redirect()->route('program-unit.index', $programId)->with('danger', 'That file has no header row - nothing was imported.');
        }

        $colIndex = [];
        foreach ($header as $i => $h) {
            $colIndex[strtolower(trim((string) $h))] = $i;
        }
        $get = function (array $row, string $col) use ($colIndex): string {
            $i = $colIndex[$col] ?? null;
            return ($i !== null && isset($row[$i])) ? trim((string) $row[$i]) : '';
        };

        $units       = [];
        $modules     = [];
        $unitOrder   = 0;
        $lessonCount = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $unitTitle = $get($row, 'unit');
            if ($unitTitle === '') {
                continue;
            }

            if (!isset($units[$unitTitle])) {
                $unit = $program->units()->firstOrNew(['title' => $unitTitle]);
                $isNewUnit = !$unit->exists;
                $unit->program_id = $program->id;

                $desc     = $get($row, 'unit_description');
                $objs     = $get($row, 'unit_objectives');
                $outcomes = $get($row, 'unit_outcomes');
                $keywords = $get($row, 'unit_keywords');
                $projTitle = $get($row, 'unit_project_title');
                $projDesc  = $get($row, 'unit_project_description');

                if ($desc !== '') { $unit->description = $desc; }
                if ($objs !== '') { $unit->objectives = $objs; }
                if ($outcomes !== '') { $unit->outcomes = array_map('trim', explode('|', $outcomes)); }
                if ($keywords !== '') { $unit->keywords = array_map('trim', explode('|', $keywords)); }
                if ($projTitle !== '') { $unit->end_of_unit_project_title = $projTitle; }
                if ($projDesc !== '') { $unit->end_of_unit_project_description = $projDesc; }
                if ($isNewUnit) { $unit->sort_order = $unitOrder; }
                $unit->save();

                $units[$unitTitle] = $unit;
                $unitOrder++;
            }
            $unit = $units[$unitTitle];

            $module = null;
            $moduleTitle = $get($row, 'module');
            if ($moduleTitle !== '') {
                $moduleKey = $unitTitle . '|' . $moduleTitle;
                if (!isset($modules[$moduleKey])) {
                    $module = $unit->modules()->firstOrNew(['title' => $moduleTitle]);
                    $module->program_unit_id = $unit->id;
                    if (!$module->exists) {
                        $module->sort_order = $unit->modules()->count();
                    }
                    $module->save();
                    $modules[$moduleKey] = $module;
                }
                $module = $modules[$moduleKey];
            }

            $lessonTitle = $get($row, 'lesson');
            if ($lessonTitle === '') {
                continue;
            }

            $lesson = ProgramClass::firstOrNew(['program_id' => $program->id, 'title' => $lessonTitle]);
            $lesson->program_id = $program->id;

            $objectives = $get($row, 'objectives');
            if ($objectives !== '') {
                $lesson->description = str_replace('|', ';', $objectives);
            }

            $classNumber = $get($row, 'class_number');
            if ($classNumber !== '' && is_numeric($classNumber)) {
                $lesson->sort_order = (int) $classNumber;
            }

            if ($module) {
                $lesson->program_module_id = $module->id;
            }

            $lesson->save();
            $lessonCount++;
        }

        fclose($handle);

        $message = count($units) . ' unit(s), ' . count($modules) . ' module(s), ' . $lessonCount . ' lesson(s) imported or updated.'
            . ' A lesson is matched by its exact title - if a title in the CSV doesn\'t exactly match an existing lesson here, it was added as a new one rather than updating it.';

        return redirect()->route('program-unit.index', $programId)->with('success', $message);
    }
}
