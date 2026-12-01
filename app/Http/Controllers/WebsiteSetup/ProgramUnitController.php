<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramClass;
use App\Models\WebsiteSetup\ProgramTerm;
use App\Models\WebsiteSetup\ProgramUnit;
use App\Services\B2Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Lets whoever can manage a Program Class course (its assigned teacher, or
 *  an admin - same rule ProgramClassController uses) organise its lessons
 *  into real Units (and, inside each, Modules - see ProgramModuleController)
 *  instead of the flat list Program Class normally renders. One page per
 *  Program; nothing here is required - a program with no units keeps
 *  rendering exactly as it always has. This is also now where a lesson
 *  itself gets added/edited from (Course Details only displays them, plus
 *  Resources, which stays editable there). */
class ProgramUnitController extends Controller
{
    private function authorizeProgram(Program $program): void
    {
        $user = Auth::user();
        if ($user && (int) $user->role_id !== 1) {
            $staffId = $user->staff->id ?? null;
            if (!$staffId || !$program->teachers()->where('staff.id', $staffId)->exists()) {
                abort(403, "You're not assigned to teach this program.");
            }
        }
    }

    public function index($programId)
    {
        $program = Program::with([
            'units.materials',
            'units.modules.materials',
            'units.modules.lessons.materials',
            'terms.units.materials',
            'terms.units.modules.materials',
            'terms.units.modules.lessons.materials',
            'programClasses.materials',
        ])->find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);

        // An academic curriculum always has exactly 6 Terms - auto-create
        // whichever ones are missing (e.g. the first time this page is
        // opened after setting Course Type) rather than making the admin
        // add each one by hand.
        if ($program->isAcademicCurriculum() && $program->terms->count() < 6) {
            $existingNumbers = $program->terms->pluck('term_number')->all();
            for ($n = 1; $n <= 6; $n++) {
                if (!in_array($n, $existingNumbers, true)) {
                    $program->terms()->create(['title' => 'Term ' . $n, 'term_number' => $n, 'sort_order' => $n]);
                }
            }
            $program->load('terms.units.materials', 'terms.units.modules.materials', 'terms.units.modules.lessons.materials');
        }

        $data['program'] = $program;
        $data['title']   = 'Units & Modules — ' . $program->title;

        return view('program-class.units.index', compact('data'));
    }

    public function store(Request $request, $programId)
    {
        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);

        $this->validateUnit($request);

        $unit = $program->units()->make($this->unitFields($request));
        if ($request->filled('program_term_id')) {
            $term = ProgramTerm::where('program_id', $program->id)->find($request->program_term_id);
            if ($term) {
                $unit->program_term_id = $term->id;
            }
        }
        $unit->save();

        return redirect()->route('program-unit.index', $programId)->with('success', 'Unit added.');
    }

    /** Sets one lesson's own display position (its sort_order) - the
     *  "pick the number" alternative to drag-and-drop, same idea as
     *  ProgramClassMaterialController::updateOrder() for Resources. Called
     *  via fetch() from the number field next to a lesson on this page. */
    public function updateLessonOrder(Request $request, $lessonId)
    {
        $lesson = ProgramClass::with('program.teachers')->find($lessonId);
        if (!$lesson) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $this->authorizeProgram($lesson->program);

        $request->validate(['sort_order' => 'required|integer|min:0']);
        $lesson->sort_order = (int) $request->sort_order;
        $lesson->save();

        return response()->json(['message' => 'Order updated.']);
    }

    /** Deletes several lessons at once (checkboxes on this page, e.g. to
     *  clean up duplicates from an accidental double-upload) - same
     *  underlying delete as program-class.delete, just batched. Called via
     *  fetch() from this page's own "Delete selected" button. Scoped to
     *  lessons that actually belong to this program, so a tampered id in
     *  the request can't delete someone else's lesson. */
    public function bulkDeleteLessons(Request $request, $programId)
    {
        $program = Program::find($programId);
        if (!$program) {
            return response()->json(['message' => 'Program not found.'], 404);
        }
        $this->authorizeProgram($program);

        $ids = array_values(array_filter((array) $request->input('lesson_ids', []), fn ($id) => is_numeric($id)));
        if (empty($ids)) {
            return response()->json(['message' => 'No lessons were selected.'], 422);
        }

        $deleted = ProgramClass::where('program_id', $program->id)->whereIn('id', $ids)->delete();

        return response()->json(['message' => $deleted . ' lesson(s) deleted.', 'deleted' => $deleted]);
    }

    /** One-click fix for lessons that were imported before review_status
     *  defaulted to Approved for admin-created content (see
     *  processCurriculumCsv() / ProgramClassRepository::store()/bulkStore())
     *  - every lesson in this program still sitting in Draft/Submitted/
     *  Coordinator Reviewed goes straight to Approved, same as a brand new
     *  admin-created one would. Admin-only: a teacher bypassing their own
     *  Coordinator this way would defeat the point of that review step. */
    public function approveAllLessons($programId)
    {
        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        if ((int) (Auth::user()->role_id ?? 0) !== 1) {
            abort(403, 'Only an admin can do this.');
        }

        $count = ProgramClass::where('program_id', $program->id)
            ->whereIn('review_status', [ProgramClass::DRAFT, ProgramClass::SUBMITTED, ProgramClass::COORDINATOR_REVIEWED, ProgramClass::CHANGES_REQUESTED])
            ->update(['review_status' => ProgramClass::APPROVED, 'approved_at' => now()]);

        return redirect()->route('program-unit.index', $programId)->with('success', $count . ' lesson(s) approved and now live on Course Details.');
    }

    public function update(Request $request, $id)
    {
        $unit = ProgramUnit::with('program')->findOrFail($id);
        $this->authorizeProgram($unit->program);

        $this->validateUnit($request);
        $unit->update($this->unitFields($request));

        return redirect()->route('program-unit.index', $unit->program_id)->with('success', 'Unit updated.');
    }

    public function destroy($id)
    {
        $unit = ProgramUnit::with('program')->findOrFail($id);
        $this->authorizeProgram($unit->program);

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
     *  title/description/sort_order/which Module it belongs to.
     *
     *  Also accepts a ZIP in that same "format already there" as the
     *  course-level bulk import (ProgramClassRepository::bulkStore()):
     *  a curriculum.csv (same columns as above) at the zip's top level or
     *  one folder deep, plus an optional materials.csv (columns: lesson,
     *  module, unit, label, file, type) and a files/ folder holding the
     *  actual documents. A row's owner is whichever of lesson/module/unit
     *  is filled in (fill in only one; module also needs unit filled in
     *  too, since a module title alone isn't unique across different
     *  units) - lets a Resource belong to a whole Module (e.g. "Module 1.4
     *  test") or a whole Unit (e.g. "Unit 1 test"/"Final assessment")
     *  instead of always being dumped onto one specific lesson. "file" is
     *  either a filename found under files/, or a plain http(s) link;
     *  "type" is normally left blank for an ordinary Resource, or set to
     *  "quiz" to attach that row's file as the LESSON's real quiz instead
     *  (lesson rows only - see importZip()). Matched by exact title,
     *  same as the lesson/module/unit rows in curriculum.csv itself. */
    public function importCsv(Request $request, $programId, B2Storage $storage, \App\Services\Quiz\QuizEngineService $quizEngine)
    {
        $program = Program::find($programId);
        if (!$program) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);

        $request->validate([
            'curriculum_file' => 'required|file|mimes:csv,txt,zip|max:20480',
        ]);

        $file = $request->file('curriculum_file');
        if (strtolower($file->getClientOriginalExtension()) === 'zip') {
            return $this->importZip($file, $program, $programId, $storage, null, $quizEngine);
        }

        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return redirect()->route('program-unit.index', $programId)->with('danger', 'That file has no header row - nothing was imported.');
        }

        $result = $this->processCurriculumCsv($handle, $header, $program);
        fclose($handle);

        return redirect()->route('program-unit.index', $programId)->with('success', $this->importMessage($result));
    }

    /** The per-Term equivalent of importCsv(), for an 'academic_curriculum'
     *  program - same curriculum.csv/materials.csv/files zip shape (no
     *  plain-CSV path here, since she only asked for this as a zip upload),
     *  except every Unit it creates/updates is scoped to THIS Term, so the
     *  same Unit title can be reused across different Terms without
     *  colliding. */
    public function importTermZip(Request $request, $termId)
    {
        $term = ProgramTerm::with('program')->find($termId);
        if (!$term) {
            return redirect()->route('dashboard')->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($term->program);

        $request->validate([
            'curriculum_file' => 'required|file|mimes:zip|max:20480',
        ]);

        return $this->importZip($request->file('curriculum_file'), $term->program, $term->program_id, app(B2Storage::class), $term, app(\App\Services\Quiz\QuizEngineService::class));
    }

    /** Shared row-processing for importCsv()'s plain-CSV path and
     *  importZip()'s curriculum.csv - creates/updates Units, Modules and
     *  Lessons exactly as importCsv()'s own doc comment describes. $term
     *  scopes every Unit this creates/matches to that Term (see
     *  importTermZip()) - null means the program's own flat Units list
     *  (program_term_id null), same as before Terms existed.
     *  @return array{units:int,modules:int,lessons:ProgramClass[]} lessons
     *  keyed by title, for importZip() to match materials.csv rows against. */
    private function processCurriculumCsv($handle, array $header, Program $program, ?ProgramTerm $term = null): array
    {
        $colIndex = [];
        foreach ($header as $i => $h) {
            $colIndex[strtolower(trim((string) $h))] = $i;
        }
        $get = function (array $row, string $col) use ($colIndex): string {
            $i = $colIndex[$col] ?? null;
            return ($i !== null && isset($row[$i])) ? trim((string) $row[$i]) : '';
        };

        $units   = [];
        $modules = [];
        $lessons = [];
        $unitOrder = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $unitTitle = $get($row, 'unit');
            if ($unitTitle === '') {
                continue;
            }

            if (!isset($units[$unitTitle])) {
                $unitQuery = $term ? $term->units() : $program->units()->whereNull('program_term_id');
                $unit = $unitQuery->firstOrNew(['title' => $unitTitle]);
                $isNewUnit = !$unit->exists;
                $unit->program_id = $program->id;
                if ($term) {
                    $unit->program_term_id = $term->id;
                }

                $desc      = $get($row, 'unit_description');
                $objs      = $get($row, 'unit_objectives');
                $outcomes  = $get($row, 'unit_outcomes');
                $keywords  = $get($row, 'unit_keywords');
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
            $isNewLesson = !$lesson->exists;
            $lesson->program_id = $program->id;

            // An admin importing their own curriculum has no one else to
            // submit it to for review - draft would just leave it invisible
            // to students forever with no obvious next step. A teacher's own
            // import still goes through the normal review workflow.
            if ($isNewLesson && (int) (Auth::user()->role_id ?? 0) === 1) {
                $lesson->review_status = ProgramClass::APPROVED;
                $lesson->approved_at   = now();
            }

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
            $lessons[$lessonTitle] = $lesson;
        }

        return [
            'units' => count($units), 'modules' => count($modules), 'lessons' => $lessons,
            // The actual rows (not just counts) - importZip()'s materials.csv
            // loop matches a module/unit-level Resource row against these by
            // title, the same way it already matches a lesson-level one
            // against $lessons. $modulesByTitle is keyed "<unit title>|
            // <module title>" since a module's title alone isn't unique
            // across different units (see $moduleKey above).
            'unitsByTitle' => $units, 'modulesByTitle' => $modules,
        ];
    }

    private function importMessage(array $result, int $materialsImported = 0): string
    {
        $message = $result['units'] . ' unit(s), ' . $result['modules'] . ' module(s), ' . count($result['lessons']) . ' lesson(s) imported or updated.';
        if ($materialsImported > 0) {
            $message .= ' ' . $materialsImported . ' material(s) attached.';
        }
        $message .= ' A lesson is matched by its exact title - if a title in the file doesn\'t exactly match an existing lesson here, it was added as a new one rather than updating it.';

        return $message;
    }

    /** The ZIP path: curriculum.csv (same columns as the plain-CSV import)
     *  plus an optional materials.csv (lesson, label, file, type) and a
     *  files/ folder - same shape as ProgramClassRepository::bulkStore(),
     *  just matching materials to a lesson by title instead of a serial
     *  number. A row with type=quiz attaches its file as that lesson's real
     *  quiz (same question CSV format - Question/Option A-D/Correct
     *  Answer/Hint/Explanation/Marks/Tag - the single-lesson Edit screen's
     *  own quiz uploader takes) via QuizEngineService::replaceQuestions(),
     *  instead of becoming a plain downloadable Resource - that's what
     *  makes it the real, gradable, take-quiz-page quiz rather than a
     *  document that merely describes one. $term (see importTermZip())
     *  scopes every Unit this creates to that Term rather than the
     *  program's own flat Units list. */
    private function importZip($zipFile, Program $program, $programId, B2Storage $storage, ?ProgramTerm $term = null, ?\App\Services\Quiz\QuizEngineService $quizEngine = null)
    {
        $tmpDir = storage_path('app/tmp/program-unit-bulk-' . uniqid());
        if (!is_dir($tmpDir) && !mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
            return redirect()->route('program-unit.index', $programId)->with('danger', 'Could not create a temporary folder to unzip into.');
        }

        try {
            $zip = new \ZipArchive();
            if ($zip->open($zipFile->getRealPath()) !== true) {
                return redirect()->route('program-unit.index', $programId)->with('danger', 'That file could not be opened as a zip.');
            }
            $zip->extractTo($tmpDir);
            $zip->close();

            $root = $this->findEntry($tmpDir, 'curriculum.csv', false)
                ? $tmpDir
                : $this->firstSubdirContaining($tmpDir, 'curriculum.csv');

            $curriculumPath = $root ? $this->findEntry($root, 'curriculum.csv', false) : null;
            if (!$curriculumPath) {
                return redirect()->route('program-unit.index', $programId)->with('danger', 'No curriculum.csv found in that zip (looked at its top level and one folder deep).');
            }

            $handle = fopen($curriculumPath, 'r');
            $header = fgetcsv($handle);
            if (!$header) {
                fclose($handle);
                return redirect()->route('program-unit.index', $programId)->with('danger', 'curriculum.csv has no header row.');
            }
            $result = $this->processCurriculumCsv($handle, $header, $program, $term);
            fclose($handle);

            $materialsPath = $this->findEntry($root, 'materials.csv', false);
            $filesDir      = $this->findEntry($root, 'files', true) ?? $this->findEntry($root, 'materials', true);
            $materialsImported = 0;
            $quizzesImported    = 0;
            $quizWarnings       = [];

            if ($materialsPath) {
                $mHandle = fopen($materialsPath, 'r');
                $mHeader = fgetcsv($mHandle);
                if ($mHeader) {
                    $mColIndex = [];
                    foreach ($mHeader as $i => $h) {
                        $mColIndex[strtolower(trim((string) $h))] = $i;
                    }

                    while (($mRow = fgetcsv($mHandle)) !== false) {
                        $lessonTitle = isset($mColIndex['lesson'], $mRow[$mColIndex['lesson']]) ? trim((string) $mRow[$mColIndex['lesson']]) : '';
                        $moduleTitle = isset($mColIndex['module'], $mRow[$mColIndex['module']]) ? trim((string) $mRow[$mColIndex['module']]) : '';
                        $unitTitle   = isset($mColIndex['unit'], $mRow[$mColIndex['unit']]) ? trim((string) $mRow[$mColIndex['unit']]) : '';
                        $label       = isset($mColIndex['label'], $mRow[$mColIndex['label']]) ? trim((string) $mRow[$mColIndex['label']]) : '';
                        $fileRef     = isset($mColIndex['file'], $mRow[$mColIndex['file']]) ? trim((string) $mRow[$mColIndex['file']]) : '';
                        $rowType     = isset($mColIndex['type'], $mRow[$mColIndex['type']]) ? strtolower(trim((string) $mRow[$mColIndex['type']])) : '';

                        // A row's owner is whichever of lesson/module/unit
                        // is filled in - a Resource for the whole Module
                        // (e.g. "Module 1.4 test") or the whole Unit (e.g.
                        // "Unit 1 test"/"Final assessment") no longer has to
                        // be dumped onto one of its lessons just because
                        // that's the only place a file could go before.
                        $owner = null;
                        $ownerColumn = [];
                        $ownerLabel = '';
                        if ($lessonTitle !== '') {
                            $owner = $result['lessons'][$lessonTitle] ?? null;
                            $ownerColumn = ['program_class_id' => $owner?->id];
                            $ownerLabel = "Lesson \"{$lessonTitle}\"";
                        } elseif ($moduleTitle !== '' && $unitTitle !== '') {
                            $owner = $result['modulesByTitle'][$unitTitle . '|' . $moduleTitle] ?? null;
                            $ownerColumn = ['program_module_id' => $owner?->id];
                            $ownerLabel = "Module \"{$moduleTitle}\"";
                        } elseif ($unitTitle !== '') {
                            $owner = $result['unitsByTitle'][$unitTitle] ?? null;
                            $ownerColumn = ['program_unit_id' => $owner?->id];
                            $ownerLabel = "Unit \"{$unitTitle}\"";
                        }

                        if (!$owner || $fileRef === '') {
                            continue;
                        }

                        // type=quiz: this row's file is a quiz-questions
                        // CSV (same format the single-lesson Edit screen's
                        // own quiz uploader takes), not a plain Resource -
                        // import it as the lesson's real, gradable quiz. A
                        // Module/Unit has no quiz of its own - only a Lesson
                        // ($ownerColumn has program_class_id) does.
                        if ($rowType === 'quiz' && $quizEngine) {
                            if (!isset($ownerColumn['program_class_id'])) {
                                $quizWarnings[] = "{$ownerLabel}: a quiz row only makes sense on a lesson, not a module or unit - skipped.";
                                continue;
                            }
                            if (preg_match('#^https?://#i', $fileRef)) {
                                $quizWarnings[] = "{$ownerLabel}: a quiz row needs a CSV file in the zip, not a link - skipped.";
                                continue;
                            }
                            $realPath = $filesDir ? $this->findEntry($filesDir, $fileRef, false) : null;
                            if (!$realPath) {
                                $quizWarnings[] = "{$ownerLabel}: quiz file \"{$fileRef}\" was not found in the zip's files folder - skipped.";
                                continue;
                            }

                            $owner->quiz_title = $label ?: ($owner->title . ' Quiz');
                            $quizFile = new \Illuminate\Http\UploadedFile($realPath, basename($fileRef), null, null, true);
                            $quizResult = $quizEngine->replaceQuestions($quizFile, \App\Services\Quiz\QuizEngineService::OWNER_PROGRAM_CLASS, $owner->id);

                            if ($quizResult['status'] === 'blocked') {
                                $quizWarnings[] = "{$ownerLabel}: " . $quizResult['message'];
                                continue;
                            }

                            $owner->quiz_link_url = route('student-panel-program-class-quiz.take-quiz', $owner->id);
                            if (isset($quizResult['marks_total'])) {
                                $owner->quiz_max_marks = (int) round($quizResult['marks_total']);
                            }
                            $owner->save();
                            $quizzesImported++;
                            continue;
                        }

                        // Same title + label already attached to this same
                        // owner from an earlier run of this same zip - don't
                        // attach a second copy of it, so re-uploading just to
                        // add/fix a couple of rows (without re-listing
                        // everything already there) is safe.
                        if ($owner->materials()->where('label', $label ?: 'Material')->exists()) {
                            continue;
                        }

                        $storageKey = null;
                        $originalFilename = null;
                        $url = null;

                        if (preg_match('#^https?://#i', $fileRef)) {
                            $url = $fileRef;
                        } else {
                            $realPath = $filesDir ? $this->findEntry($filesDir, $fileRef, false) : null;
                            if (!$realPath) {
                                continue;
                            }
                            $uploadedFile = new \Illuminate\Http\UploadedFile($realPath, basename($fileRef), null, null, true);
                            $uploaded = $storage->upload($uploadedFile, 'program-class-materials');
                            if (!$uploaded['ok']) {
                                continue;
                            }
                            $storageKey       = $uploaded['storage_key'];
                            $originalFilename = $uploaded['original_filename'];
                        }

                        \App\Models\WebsiteSetup\ProgramClassMaterial::create(array_merge($ownerColumn, [
                            'label'             => $label ?: 'Material',
                            'url'               => $storageKey ? null : $url,
                            'storage_key'       => $storageKey,
                            'original_filename' => $originalFilename,
                            'sort_order'        => $owner->materials()->count(),
                        ]));
                        $materialsImported++;
                    }
                }
                fclose($mHandle);
            }

            $message = $this->importMessage($result, $materialsImported);
            if ($quizzesImported > 0) {
                $message .= ' ' . $quizzesImported . ' quiz(zes) attached.';
            }
            if ($quizWarnings) {
                $message .= ' But: ' . implode(' ', $quizWarnings);
            }

            return redirect()->route('program-unit.index', $programId)->with('success', $message);
        } catch (\Throwable $th) {
            \Log::error('Program Unit Bulk Import Error: ' . $th->getMessage());
            return redirect()->route('program-unit.index', $programId)->with('danger', 'Something went wrong reading that zip: ' . $th->getMessage());
        } finally {
            $this->deleteDirectoryRecursively($tmpDir);
        }
    }

    private function firstSubdirContaining(string $tmpDir, string $filename): ?string
    {
        foreach (scandir($tmpDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $sub = $tmpDir . '/' . $entry;
            if (is_dir($sub) && $this->findEntry($sub, $filename, false)) {
                return $sub;
            }
        }
        return null;
    }

    /** Same case-insensitive top-level lookup as
     *  ProgramClassRepository::findEntryCaseInsensitive(). */
    private function findEntry(?string $dir, string $name, bool $isDir): ?string
    {
        if ($dir === null || !is_dir($dir)) {
            return null;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (strtolower($entry) === strtolower($name) && ($isDir ? is_dir($path) : is_file($path))) {
                return $path;
            }
        }
        return null;
    }

    private function deleteDirectoryRecursively(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->deleteDirectoryRecursively($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
