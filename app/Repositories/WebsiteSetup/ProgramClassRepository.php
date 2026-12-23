<?php

namespace App\Repositories\WebsiteSetup;

use App\Models\Staff\Staff;
use App\Models\WebsiteSetup\ProgramClass;
use App\Models\WebsiteSetup\ProgramClassActivity;
use App\Models\WebsiteSetup\ProgramClassMaterial;
use App\Models\WebsiteSetup\ProgramClassOutcome;
use App\Services\B2Storage;
use App\Services\Quiz\QuizEngineService;
use App\Traits\ReturnFormatTrait;
use Illuminate\Support\Facades\DB;

/** Mirrors ClassContentLessonRepository + the review parts of
 *  ClassContentModuleRepository, flattened onto one model and simplified
 *  to a single reviewer (Coordinator's decision is final - no separate
 *  Admin approval tier) since this is meant to replace Class Content for
 *  program-based courses, not add a second heavy workflow next to it. */
class ProgramClassRepository
{
    use ReturnFormatTrait;

    private B2Storage $storage;
    private QuizEngineService $quizEngine;

    public function __construct(B2Storage $storage, QuizEngineService $quizEngine)
    {
        $this->storage    = $storage;
        $this->quizEngine = $quizEngine;
    }

    public function forProgram(int $programId)
    {
        return ProgramClass::where('program_id', $programId)
            ->withCount(['materials', 'activities', 'outcomes'])
            ->orderBy('sort_order')
            ->get();
    }

    public function show(int $id): ?ProgramClass
    {
        return ProgramClass::with(['materials', 'activities', 'outcomes', 'creator', 'coordinator', 'program'])->find($id);
    }

    public function store($request, int $programId, ?int $staffId, bool $isAdmin = false): array
    {
        try {
            $row             = new ProgramClass();
            $row->program_id = $programId;
            $row->title       = $request->title;
            $row->description = $request->description;
            $row->video_url   = trim((string) $request->video_url) ?: null;
            $row->class_date  = $request->class_date ?: null;
            $row->sort_order  = (int) $request->sort_order;
            $row->program_module_id = $request->program_module_id ?: null;
            $row->created_by  = $staffId;
            // An admin has no one else to submit this to for review - draft
            // would just leave it invisible to students with no obvious
            // next step. A teacher's own lesson still goes through the
            // normal submit/coordinator/approve workflow.
            if ($isAdmin) {
                $row->review_status = ProgramClass::APPROVED;
                $row->approved_at   = now();
            }
            $warnings = $this->fillProjectAndQuiz($row, $request);
            $row->save();

            $warnings = array_merge($warnings, $this->syncChildren($row, $request));
            if ($quizCsvWarning = $this->applyQuizCsv($row, $request)) {
                $warnings[] = $quizCsvWarning;
            }

            $message = ___('alert.created_successfully') . ($warnings ? ' — but: ' . implode(' ', $warnings) : '');
            return $this->responseWithSuccess($message, ['id' => $row->id]);
        } catch (\Throwable $th) {
            \Log::error('ProgramClass Store Error: ' . $th->getMessage());
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    /** Imports a whole course's lessons (+ materials) from one zip, instead
     *  of the single-lesson form repeated by hand. Expected shape, found
     *  anywhere at the zip's top level or one folder deep (tolerates the
     *  common "zipped the containing folder, not its contents" mistake):
     *    lessons.csv    - one row per lesson: serial, title, date
     *                     (optional), description (optional), video_url
     *                     (optional). serial doubles as the lesson order
     *                     and the join key materials.csv uses.
     *    materials.csv  - optional, one row per material: serial (which
     *                     lesson), label, file (either a filename found
     *                     under files/, or a plain http(s) link - same
     *                     "upload a file, or paste a link instead" choice
     *                     the single-lesson form offers), type (optional -
     *                     blank for an ordinary Resource, or "quiz" to
     *                     attach that row's file as the lesson's real quiz
     *                     instead, via QuizEngineService::replaceQuestions()
     *                     - same question CSV format - Question/Option
     *                     A-D/Correct Answer/Hint/Explanation/Marks/Tag -
     *                     the single-lesson Edit screen's own quiz uploader
     *                     takes - rather than a plain downloadable file).
     *    files/         - the actual documents materials.csv's file
     *                     column points to (also accepts a folder named
     *                     "materials" instead of "files").
     *  A row missing something it needs is skipped with a warning rather
     *  than failing the whole import - the lessons.csv file itself missing
     *  or empty is the only thing that aborts everything. */
    public function bulkStore($zipFile, int $programId, ?int $staffId, bool $isAdmin = false): array
    {
        $tmpDir = storage_path('app/tmp/program-class-bulk-' . uniqid());
        if (!is_dir($tmpDir) && !mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
            return $this->responseWithError("Could not create a temporary folder to unzip into.", []);
        }

        try {
            $zip = new \ZipArchive();
            if ($zip->open($zipFile->getRealPath()) !== true) {
                return $this->responseWithError('That file could not be opened as a zip.', []);
            }
            $zip->extractTo($tmpDir);
            $zip->close();

            $root = $this->resolveBulkRoot($tmpDir);

            $lessonsCsvPath = $this->findEntryCaseInsensitive($root, 'lessons.csv', isDir: false);
            if (!$lessonsCsvPath) {
                return $this->responseWithError("No lessons.csv found in that zip (looked at its top level and one folder deep).", []);
            }

            $lessonRows = $this->readCsvAssoc($lessonsCsvPath);
            if (!$lessonRows) {
                return $this->responseWithError('lessons.csv has no rows.', []);
            }

            $materialsCsvPath = $this->findEntryCaseInsensitive($root, 'materials.csv', isDir: false);
            $materialRows     = $materialsCsvPath ? $this->readCsvAssoc($materialsCsvPath) : [];

            $filesDir = $this->findEntryCaseInsensitive($root, 'files', isDir: true)
                ?? $this->findEntryCaseInsensitive($root, 'materials', isDir: true);

            $materialsBySerial = [];
            foreach ($materialRows as $m) {
                $serial = trim((string) ($m['serial'] ?? ''));
                if ($serial === '') {
                    continue;
                }
                $materialsBySerial[$serial][] = $m;
            }

            $warnings         = [];
            $createdLessons   = 0;
            $createdMaterials = 0;
            $createdQuizzes   = 0;

            DB::beginTransaction();
            try {
                foreach ($lessonRows as $i => $row) {
                    $title  = trim((string) ($row['title'] ?? ''));
                    $serial = trim((string) ($row['serial'] ?? ''));

                    if ($title === '') {
                        $warnings[] = 'Row ' . ($i + 2) . ' in lessons.csv has no title - skipped.';
                        continue;
                    }

                    // Match by exact title so re-uploading the same (or a
                    // refined) zip updates the existing lesson instead of
                    // creating a duplicate - re-running this by accident,
                    // or on purpose to refresh content, is now safe.
                    $class = ProgramClass::firstOrNew(['program_id' => $programId, 'title' => $title]);
                    $wasNew = !$class->exists;
                    $class->program_id  = $programId;
                    $class->title       = $title;
                    $class->description = ($row['description'] ?? '') !== '' ? $row['description'] : null;
                    $class->video_url   = ($row['video_url'] ?? '') !== '' ? $row['video_url'] : null;
                    $class->class_date  = ($row['date'] ?? '') !== '' ? $row['date'] : null;
                    $class->sort_order  = $serial !== '' ? (int) $serial : $i;
                    if ($wasNew) {
                        $class->created_by = $staffId;
                        // Same reasoning as store() above - an admin's own
                        // bulk import has no one to submit it to for review.
                        if ($isAdmin) {
                            $class->review_status = ProgramClass::APPROVED;
                            $class->approved_at   = now();
                        }
                    }
                    $class->save();
                    $createdLessons++;

                    foreach (($materialsBySerial[$serial] ?? []) as $mi => $mat) {
                        $label   = trim((string) ($mat['label'] ?? '')) ?: 'Material';
                        $fileRef = trim((string) ($mat['file'] ?? ''));
                        $rowType = strtolower(trim((string) ($mat['type'] ?? '')));

                        if ($fileRef === '') {
                            $warnings[] = "Lesson \"{$title}\": a materials.csv row has no file or link - skipped.";
                            continue;
                        }

                        // type=quiz: this row's file is a quiz-questions
                        // CSV, not a plain Resource - import it as the
                        // lesson's real, gradable quiz instead (same path
                        // the single-lesson Edit screen's own quiz uploader
                        // uses), so it isn't just a document that describes
                        // one. See ProgramUnitController::importZip() for
                        // the matching Units & Modules path.
                        if ($rowType === 'quiz') {
                            if (preg_match('#^https?://#i', $fileRef)) {
                                $warnings[] = "Lesson \"{$title}\": a quiz row needs a CSV file in the zip, not a link - skipped.";
                                continue;
                            }
                            $realPath = $filesDir ? $this->findEntryCaseInsensitive($filesDir, $fileRef, isDir: false) : null;
                            if (!$realPath) {
                                $warnings[] = "Lesson \"{$title}\": quiz file \"{$fileRef}\" was not found in the zip's files folder - skipped.";
                                continue;
                            }

                            $class->quiz_title = $label !== 'Material' ? $label : ($class->title . ' Quiz');
                            $quizFile = new \Illuminate\Http\UploadedFile($realPath, basename($fileRef), null, null, true);
                            $quizResult = $this->quizEngine->replaceQuestions($quizFile, QuizEngineService::OWNER_PROGRAM_CLASS, $class->id);

                            if ($quizResult['status'] === 'blocked') {
                                $warnings[] = "Lesson \"{$title}\": " . $quizResult['message'];
                                continue;
                            }

                            $class->quiz_link_url = route('student-panel-program-class-quiz.take-quiz', $class->id);
                            if (isset($quizResult['marks_total'])) {
                                $class->quiz_max_marks = (int) round($quizResult['marks_total']);
                            }
                            $class->save();
                            $createdQuizzes++;
                            continue;
                        }

                        // Same title + label already attached to this
                        // lesson from an earlier run of this same zip -
                        // don't attach a second copy of it.
                        if (!$wasNew && $class->materials()->where('label', $label)->exists()) {
                            continue;
                        }

                        $storageKey = null;
                        $originalFilename = null;
                        $url = null;

                        if (preg_match('#^https?://#i', $fileRef)) {
                            $url = $fileRef;
                        } else {
                            $realPath = $filesDir ? $this->findEntryCaseInsensitive($filesDir, $fileRef, isDir: false) : null;
                            if (!$realPath) {
                                $warnings[] = "Lesson \"{$title}\": file \"{$fileRef}\" was not found in the zip's files folder - skipped.";
                                continue;
                            }
                            $uploadedFile = new \Illuminate\Http\UploadedFile($realPath, basename($fileRef), null, null, true);
                            $uploaded = $this->storage->upload($uploadedFile, 'program-class-materials');
                            if (!$uploaded['ok']) {
                                $warnings[] = "Lesson \"{$title}\", material \"{$label}\": " . $uploaded['message'];
                                continue;
                            }
                            $storageKey       = $uploaded['storage_key'];
                            $originalFilename = $uploaded['original_filename'];
                        }

                        ProgramClassMaterial::create([
                            'program_class_id'  => $class->id,
                            'label'             => $label,
                            'url'               => $storageKey ? null : $url,
                            'storage_key'       => $storageKey,
                            'original_filename' => $originalFilename,
                            'sort_order'        => $mi,
                            // Hidden from students until the teacher deliberately
                            // ticks it on (after the class, once they've decided
                            // what to share) - see program-class-material.toggle-visibility.
                            'is_visible'        => false,
                        ]);
                        $createdMaterials++;
                    }
                }

                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }

            if ($createdLessons === 0) {
                return $this->responseWithError('No lessons could be imported - every row in lessons.csv was missing a title.', []);
            }

            $message = "Imported or updated {$createdLessons} lesson" . ($createdLessons === 1 ? '' : 's')
                . " and attached {$createdMaterials} material" . ($createdMaterials === 1 ? '' : 's') . '.'
                . ' A lesson is matched by its exact title, so re-uploading the same zip is safe - it updates what\'s there instead of duplicating it.';
            if ($createdQuizzes > 0) {
                $message .= " {$createdQuizzes} quiz(zes) attached.";
            }
            if ($warnings) {
                $message .= ' Some rows were skipped - ' . implode(' ', $warnings);
            }

            return $this->responseWithSuccess($message, ['created' => $createdLessons, 'materials' => $createdMaterials, 'quizzes' => $createdQuizzes]);
        } catch (\Throwable $th) {
            \Log::error('ProgramClass Bulk Import Error: ' . $th->getMessage());
            return $this->responseWithError('Something went wrong reading that zip: ' . $th->getMessage(), []);
        } finally {
            $this->deleteDirectoryRecursively($tmpDir);
        }
    }

    /** Tolerates the common "zipped the folder itself, not its contents"
     *  mistake - if lessons.csv isn't at the top, looks one level down. */
    private function resolveBulkRoot(string $tmpDir): string
    {
        if ($this->findEntryCaseInsensitive($tmpDir, 'lessons.csv', isDir: false)) {
            return $tmpDir;
        }
        foreach (scandir($tmpDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $sub = $tmpDir . '/' . $entry;
            if (is_dir($sub) && $this->findEntryCaseInsensitive($sub, 'lessons.csv', isDir: false)) {
                return $sub;
            }
        }
        return $tmpDir;
    }

    private function findEntryCaseInsensitive(?string $dir, string $name, bool $isDir): ?string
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

    /** Reads a CSV into an array of associative rows keyed by its header
     *  row (lower-cased, trimmed) - so column order in the source file
     *  doesn't matter, only the column names do. */
    private function readCsvAssoc(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) {
            return [];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return [];
        }
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) === 1 && trim((string) $row[0]) === '') {
                continue;
            }
            $assoc = [];
            foreach ($header as $i => $key) {
                $assoc[$key] = isset($row[$i]) ? trim((string) $row[$i]) : '';
            }
            $rows[] = $assoc;
        }
        fclose($handle);
        return $rows;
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

    public function update($request, int $id): array
    {
        try {
            $row              = ProgramClass::findOrFail($id);
            $row->title       = $request->title;
            $row->description = $request->description;
            $row->video_url   = trim((string) $request->video_url) ?: null;
            $row->class_date  = $request->class_date ?: null;
            $row->sort_order  = (int) $request->sort_order;
            $row->program_module_id = $request->program_module_id ?: null;
            $warnings = $this->fillProjectAndQuiz($row, $request);
            $row->save();

            $warnings = array_merge($warnings, $this->syncChildren($row, $request));
            if ($quizCsvWarning = $this->applyQuizCsv($row, $request)) {
                $warnings[] = $quizCsvWarning;
            }

            $message = ___('alert.updated_successfully') . ($warnings ? ' — but: ' . implode(' ', $warnings) : '');
            return $this->responseWithSuccess($message, []);
        } catch (\Throwable $th) {
            \Log::error('ProgramClass Update Error: ' . $th->getMessage());
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function destroy(int $id): array
    {
        try {
            ProgramClass::findOrFail($id)->delete();
            return $this->responseWithSuccess(___('alert.deleted_successfully'), []);
        } catch (\Throwable $th) {
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function submit(int $id): array
    {
        $row = ProgramClass::find($id);
        if (!$row || !in_array($row->review_status, [ProgramClass::DRAFT, ProgramClass::CHANGES_REQUESTED], true)) {
            return $this->responseWithError('This can only be submitted from Draft or Changes Requested.', []);
        }

        $row->review_status = ProgramClass::SUBMITTED;
        $row->submitted_at  = now();
        $row->save();

        if ($row->creator) {
            $row->creator->coordinators->each(function (Staff $coordinator) use ($row) {
                if ($coordinator->user_id) {
                    \App\Services\Portal\PortalNotifier::send(
                        $coordinator->user_id,
                        'Lesson submitted for review',
                        $row->title,
                        $this->courseDetailsUrl($row->program)
                    );
                }
            });
        }

        // Admin can act on a freshly-Submitted lesson directly too (not
        // just once a coordinator forwards it), so they should hear about
        // it immediately as well - not only after that second step.
        $this->notifyAdmins('Lesson submitted for review', $row);

        return $this->responseWithSuccess('Submitted for review.', []);
    }

    private function coordinateeIds(?int $coordinatorStaffId): ?array
    {
        if ($coordinatorStaffId === null) {
            return null;
        }
        return Staff::find($coordinatorStaffId)?->coordinatees->pluck('id')->toArray() ?? [];
    }

    public function forCoordinator(?string $status = null, ?int $coordinatorStaffId = null)
    {
        $coordinateeIds = $this->coordinateeIds($coordinatorStaffId);

        return ProgramClass::with(['program', 'creator'])
            ->when($coordinateeIds !== null, fn ($q) => $q->whereIn('created_by', $coordinateeIds))
            ->when($status, fn ($q) => $q->where('review_status', $status))
            ->when(!$status, fn ($q) => $q->whereIn('review_status', [ProgramClass::SUBMITTED, ProgramClass::CHANGES_REQUESTED]))
            ->orderByDesc('id')
            ->paginate(20);
    }

    public function outsideCoordinatorScope(ProgramClass $row, ?int $coordinatorStaffId): bool
    {
        $coordinateeIds = $this->coordinateeIds($coordinatorStaffId);
        return $coordinateeIds !== null && !in_array((int) $row->created_by, $coordinateeIds, true);
    }

    public function statusCounts(?int $createdBy = null, ?int $coordinatorStaffId = null): array
    {
        $coordinateeIds = $this->coordinateeIds($coordinatorStaffId);

        $rows = ProgramClass::selectRaw('review_status, count(*) as total')
            ->when($createdBy, fn ($q) => $q->where('created_by', $createdBy))
            ->when($coordinateeIds !== null, fn ($q) => $q->whereIn('created_by', $coordinateeIds))
            ->groupBy('review_status')
            ->pluck('total', 'review_status');

        return [
            ProgramClass::DRAFT             => (int) ($rows[ProgramClass::DRAFT] ?? 0),
            ProgramClass::SUBMITTED         => (int) ($rows[ProgramClass::SUBMITTED] ?? 0),
            ProgramClass::CHANGES_REQUESTED => (int) ($rows[ProgramClass::CHANGES_REQUESTED] ?? 0),
            ProgramClass::APPROVED          => (int) ($rows[ProgramClass::APPROVED] ?? 0),
        ];
    }

    /** Same two-tier flow as Class Content: Coordinator doesn't approve
     *  outright, they send it on to Admin (or send it back to the
     *  teacher). Admin's decision below is what actually makes it live. */
    public function coordinatorDecision($request, int $id, ?int $coordinatorStaffId): array
    {
        $row = ProgramClass::find($id);
        if (!$row) {
            return $this->responseWithError(___('alert.not_found'), []);
        }

        $decisionIsChanges = $request->input('decision') === 'request_changes';

        $row->coordinator_feedback    = $request->input('feedback');
        $row->coordinator_id          = $coordinatorStaffId;
        $row->coordinator_reviewed_at = now();
        $row->review_status = $decisionIsChanges
            ? ProgramClass::CHANGES_REQUESTED
            : ProgramClass::COORDINATOR_REVIEWED;
        $row->save();

        if ($decisionIsChanges) {
            if ($row->creator && $row->creator->user_id) {
                \App\Services\Portal\PortalNotifier::send(
                    $row->creator->user_id,
                    'Changes requested',
                    $row->title,
                    $this->courseDetailsUrl($row->program)
                );
            }
        } else {
            $this->notifyAdmins('Lesson ready for your approval', $row);
        }

        return $this->responseWithSuccess('Saved.', []);
    }

    /** Admin's decision is final: Approve makes it live on Course Details,
     *  Request changes sends it straight back to the teacher. Admin can
     *  act on a lesson that's merely Submitted too (not just
     *  Coordinator-reviewed) - same "sees/edits everything" bypass used
     *  everywhere else in this app, and it keeps a lesson from getting
     *  stuck forever on a program with no coordinator assigned yet. */
    public function adminDecision($request, int $id, ?int $adminStaffId): array
    {
        $row = ProgramClass::find($id);
        if (!$row) {
            return $this->responseWithError(___('alert.not_found'), []);
        }

        $decisionIsChanges = $request->input('decision') === 'request_changes';

        $row->admin_feedback = $request->input('feedback');

        if ($decisionIsChanges) {
            $row->review_status = ProgramClass::CHANGES_REQUESTED;
        } else {
            $row->review_status = ProgramClass::APPROVED;
            $row->approved_by   = $adminStaffId;
            $row->approved_at   = now();
        }
        $row->save();

        if ($row->creator && $row->creator->user_id) {
            \App\Services\Portal\PortalNotifier::send(
                $row->creator->user_id,
                $decisionIsChanges ? 'Changes requested' : 'Lesson approved',
                $row->title,
                $this->courseDetailsUrl($row->program)
            );
        }

        return $this->responseWithSuccess('Saved.', []);
    }

    /** No single "the admin" user to notify - send to every User whose
     *  role_id is 1 (Super Admin), same bypass role used everywhere else
     *  in this app. */
    private function notifyAdmins(string $title, ProgramClass $row): void
    {
        \App\Models\User::where('role_id', 1)->get()->each(function ($admin) use ($title, $row) {
            \App\Services\Portal\PortalNotifier::send(
                $admin->id,
                $title,
                $row->title,
                $this->courseDetailsUrl($row->program)
            );
        });
    }

    /** The Teacher this notification goes to doesn't have program_update
     *  (Website Setup is admin-only), so the link has to be their
     *  category's own Course Details page, not program.edit. */
    /** Public so both ProgramClassController (teacher redirects) and
     *  ProgramClassCoordinatorController (coordinator redirects) can reuse
     *  this same Program -> category -> route mapping, instead of each
     *  duplicating it. */
    public function courseDetailsUrl(?\App\Models\WebsiteSetup\Program $program): string
    {
        if (!$program) {
            return route('dashboard');
        }

        // Matched on the category's stable `key`, not its admin-editable
        // `name` - an admin renaming a category for branding used to make
        // this silently fall through to 'dashboard' for every one of its
        // programs (see teachesInCategory()'s own comment for the same fix).
        $routeName = match ($program->category?->key) {
            'homeschooling'    => 'homeschooling.course-details',
            'academics_boost'  => 'core-academics.course-details',
            'beyond_academics' => 'beyond-academics.course-details',
            'beyond_screens'   => 'beyond-screens.course-details',
            default            => 'dashboard',
        };

        return route($routeName) . '?program=' . $program->id;
    }

    /** Project/Quiz/Worksheet/Assignment all have the exact same shape
     *  (title/description/link/max_marks, "all or nothing" keyed off
     *  title presence), now plus an optional uploaded file - same
     *  B2Storage convention Materials already uses. A file already on
     *  the row (from an earlier save) is left untouched unless a new one
     *  is submitted this time; the Link field stays independently
     *  editable either way. Returns any upload-failure warnings, same
     *  shape syncChildren()'s own warnings array uses. */
    private function fillProjectAndQuiz(ProgramClass $row, $request): array
    {
        $warnings = [];

        foreach (['project', 'quiz', 'worksheet', 'assignment'] as $type) {
            $title = trim((string) $request->input("{$type}_title"));
            $row->{"{$type}_title"} = $title ?: null;

            if ($title === '') {
                $row->{"{$type}_description"}       = null;
                $row->{"{$type}_link_url"}           = null;
                $row->{"{$type}_max_marks"}          = null;
                $row->{"{$type}_storage_key"}        = null;
                $row->{"{$type}_original_filename"}  = null;
                continue;
            }

            $row->{"{$type}_description"} = $request->input("{$type}_description");
            $row->{"{$type}_max_marks"}   = $request->input("{$type}_max_marks") ?: null;
            $row->{"{$type}_link_url"}    = trim((string) $request->input("{$type}_link_url")) ?: null;

            // Quiz has no generic file upload of its own - its "Browse"
            // button is the question-CSV uploader (applyQuizCsv()), kept
            // deliberately singular rather than offering two different
            // uploads on the same card.
            if ($type === 'quiz') {
                continue;
            }

            $file = $request->file("{$type}_file");
            if ($file && !$file->isValid()) {
                $warnings[] = ucfirst($type) . ": the file didn't upload properly (code {$file->getError()}) - try again.";
            } elseif ($file && $file->isValid()) {
                $uploaded = $this->storage->upload($file, "program-class-{$type}");
                if ($uploaded['ok']) {
                    $row->{"{$type}_storage_key"}       = $uploaded['storage_key'];
                    $row->{"{$type}_original_filename"} = $uploaded['original_filename'];
                } else {
                    $warnings[] = ucfirst($type) . ': ' . $uploaded['message'];
                }
            }
        }

        return $warnings;
    }

    /** If a CSV of quiz questions was uploaded, imports it against this
     *  lesson (QuizEngineService::replaceQuestions() - refuses and returns
     *  a warning instead if students already attempted the existing set)
     *  and points quiz_link_url at the real take-quiz page, so the
     *  existing student-facing "Open quiz →" anchor on Course Details
     *  needs no changes at all. A quiz with no CSV ever uploaded keeps its
     *  plain typed-in link exactly as before - this only ever runs when a
     *  file was actually submitted. When every row in the CSV carries its
     *  own "Marks" value, quiz_max_marks is set to their sum automatically
     *  (replacing whatever was typed in that field) so the total shown to
     *  students always matches what the questions actually add up to.
     *  Returns a warning string, or null. */
    private function applyQuizCsv(ProgramClass $row, $request): ?string
    {
        if (!$request->hasFile('bulk_questions_file')) {
            return null;
        }

        if (!$row->quiz_title) {
            return 'A quiz title is required to attach quiz questions - the CSV was not processed.';
        }

        $result = $this->quizEngine->replaceQuestions($request->file('bulk_questions_file'), QuizEngineService::OWNER_PROGRAM_CLASS, $row->id);

        if ($result['status'] === 'blocked') {
            return $result['message'];
        }

        $row->quiz_link_url = route('student-panel-program-class-quiz.take-quiz', $row->id);
        if (isset($result['marks_total'])) {
            // quiz_max_marks is a whole-number column; a question's marks
            // can carry decimals (e.g. 0.5), but the quiz total shown to
            // students is rounded to the nearest whole mark.
            $row->quiz_max_marks = (int) round($result['marks_total']);
        }
        $row->save();

        return null;
    }

    /** Same shape HomeworkRepository::getQuizAnalytics() returns, built
     *  from the same shared QuizEngineService - lets this lesson's quiz
     *  reuse the exact Homework quiz-analytics view. Submissions come from
     *  program_class_marks (where this quiz auto-grades to), not
     *  homework_students. */
    public function getQuizAnalytics(int $programClassId): array
    {
        $class    = ProgramClass::findOrFail($programClassId);
        $maxMarks = (float) ($class->quiz_max_marks ?? 0);

        $submissions = DB::table('program_class_marks as pcm')
            ->join('students as s', 's.id', '=', 'pcm.student_id')
            ->where('pcm.program_class_id', $programClassId)
            ->where('pcm.assessment_type', 'quiz')
            ->orderByDesc('pcm.marks')
            ->orderBy('s.first_name')
            ->get([
                'pcm.student_id',
                'pcm.marks',
                DB::raw("TRIM(CONCAT(COALESCE(s.first_name,''),' ',COALESCE(s.last_name,''))) as student_name"),
            ]);

        $stats = $this->quizEngine->questionStats(QuizEngineService::OWNER_PROGRAM_CLASS, $programClassId, $submissions, $maxMarks);

        return ['homework' => (object) ['id' => $class->id, 'title' => $class->quiz_title]] + $stats;
    }

    private function syncChildren(ProgramClass $class, $request): array
    {
        $warnings = [];

        ProgramClassMaterial::where('program_class_id', $class->id)->delete();
        foreach ((array) $request->input('materials.label', []) as $i => $label) {
            $label = trim((string) $label);

            $storageKey = $request->input("materials.existing_storage_key.{$i}") ?: null;
            $originalFilename = $request->input("materials.existing_original_filename.{$i}") ?: null;
            $url = trim((string) $request->input("materials.url.{$i}"));

            $file = $request->file("materials.file.{$i}");
            if ($file && !$file->isValid()) {
                $warnings[] = "\"" . ($label ?: 'Untitled material') . "\": the file didn't upload properly (code {$file->getError()}) - try again.";
            } elseif ($file && $file->isValid()) {
                $uploaded = $this->storage->upload($file, 'program-class-materials');
                if ($uploaded['ok']) {
                    $storageKey = $uploaded['storage_key'];
                    $originalFilename = $uploaded['original_filename'];
                    $url = '';
                } else {
                    $warnings[] = "\"" . ($label ?: 'Untitled material') . "\": " . $uploaded['message'];
                }
            }

            if ($label === '' && !$storageKey && $url === '') {
                continue;
            }

            if ($label === '') {
                $label = $originalFilename ?: 'Link';
            }

            ProgramClassMaterial::create([
                'program_class_id' => $class->id,
                'label'             => $label,
                'url'               => $storageKey ? null : $url,
                'storage_key'       => $storageKey,
                'original_filename' => $originalFilename,
                'sort_order'        => $i,
                // Same hidden-by-default rule as quickAdd()/bulk import - see there.
                'is_visible'        => false,
            ]);
        }

        ProgramClassActivity::where('program_class_id', $class->id)->delete();
        foreach ((array) $request->input('activities.title', []) as $i => $title) {
            if (trim((string) $title) === '') {
                continue;
            }

            $storageKey = $request->input("activities.existing_storage_key.{$i}") ?: null;
            $originalFilename = $request->input("activities.existing_original_filename.{$i}") ?: null;

            $file = $request->file("activities.file.{$i}");
            if ($file && !$file->isValid()) {
                $warnings[] = "\"{$title}\": the file didn't upload properly (code {$file->getError()}) - try again.";
            } elseif ($file && $file->isValid()) {
                $uploaded = $this->storage->upload($file, 'program-class-activities');
                if ($uploaded['ok']) {
                    $storageKey = $uploaded['storage_key'];
                    $originalFilename = $uploaded['original_filename'];
                } else {
                    $warnings[] = "\"{$title}\": " . $uploaded['message'];
                }
            }

            ProgramClassActivity::create([
                'program_class_id'  => $class->id,
                'title'             => $title,
                'description'       => $request->input("activities.description.{$i}"),
                'video_url'         => trim((string) $request->input("activities.video_url.{$i}")) ?: null,
                'link_url'          => trim((string) $request->input("activities.link_url.{$i}")) ?: null,
                'storage_key'       => $storageKey,
                'original_filename' => $originalFilename,
                'sort_order'        => $i,
            ]);
        }

        ProgramClassOutcome::where('program_class_id', $class->id)->delete();
        foreach ((array) $request->input('outcomes', []) as $i => $text) {
            if (trim((string) $text) === '') {
                continue;
            }
            ProgramClassOutcome::create([
                'program_class_id' => $class->id,
                'outcome_text'      => $text,
                'sort_order'        => $i,
            ]);
        }

        return $warnings;
    }
}
