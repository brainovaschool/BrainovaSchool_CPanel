<?php

namespace App\Repositories\WebsiteSetup;

use App\Enums\Settings;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramClass;
use App\Models\WebsiteSetup\ProgramClassMaterial;
use App\Models\WebsiteSetup\ProgramModule;
use App\Models\WebsiteSetup\ProgramUnit;
use App\Services\ProgramCsvImportService;
use App\Traits\CommonHelperTrait;
use App\Traits\ReturnFormatTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProgramRepository
{
    use ReturnFormatTrait;
    use CommonHelperTrait;

    private $program;
    private ProgramCsvImportService $csvImport;

    public function __construct(Program $program, ProgramCsvImportService $csvImport)
    {
        $this->program = $program;
        $this->csvImport = $csvImport;
    }

    public function getAll(array $filters = [])
    {
        return $this->program->with(['category', 'focus'])
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('program_category_id', $v))
            ->when($filters['focus_area'] ?? null, fn ($q, $v) => $q->where('program_focus_id', $v))
            ->when($filters['class'] ?? null, fn ($q, $v) => $q->where('classes_id', $v))
            ->when($filters['section'] ?? null, fn ($q, $v) => $q->where('section_id', $v))
            ->when($filters['subject'] ?? null, fn ($q, $v) => $q->where('subject_id', $v))
            ->orderBy('program_category_id')->orderBy('sort_order')->orderBy('title')
            ->paginate(Settings::PAGINATE)->withQueryString();
    }

    public function show($id)
    {
        return $this->program->with(['teachers', 'students', 'internalCost'])->find($id);
    }

    public function store($request)
    {
        DB::beginTransaction();
        try {
            $row = new $this->program;
            $this->fill($row, $request);

            if ($request->hasFile('image')) {
                $row->upload_id = $this->UploadImageCreate($request->image, 'backend/uploads/programs');
            }
            if ($request->hasFile('detail_image')) {
                $row->detail_upload_id = $this->UploadImageCreate($request->detail_image, 'backend/uploads/programs');
            }

            $row->slug = $this->uniqueSlug($request->title);
            $row->save();
            $row->teachers()->sync((array) $request->input('teacher_ids', []));
            $row->students()->sync((array) $request->input('student_ids', []));

            DB::commit();
            return $this->responseWithSuccess(___('alert.created_successfully'), []);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $row = $this->program->findOrFail($id);
            $this->fill($row, $request);

            if ($request->hasFile('image')) {
                $row->upload_id = $this->UploadImageUpdate($request->image, 'backend/uploads/programs', $row->upload_id);
            }
            if ($request->hasFile('detail_image')) {
                $row->detail_upload_id = $this->UploadImageUpdate($request->detail_image, 'backend/uploads/programs', $row->detail_upload_id);
            }

            $row->slug = $this->uniqueSlug($request->title, $row->id);
            $row->save();
            $row->teachers()->sync((array) $request->input('teacher_ids', []));
            $row->students()->sync((array) $request->input('student_ids', []));

            DB::commit();
            return $this->responseWithSuccess(___('alert.updated_successfully'), []);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $row = $this->program->findOrFail($id);
            $this->UploadImageDelete($row->upload_id);
            $this->UploadImageDelete($row->detail_upload_id);
            $row->delete();

            DB::commit();
            return $this->responseWithSuccess(___('alert.deleted_successfully'), []);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function bulkDestroy(array $ids)
    {
        DB::beginTransaction();
        try {
            foreach ($this->program->whereIn('id', $ids)->get() as $row) {
                $this->UploadImageDelete($row->upload_id);
                $this->UploadImageDelete($row->detail_upload_id);
                $row->delete();
            }
            DB::commit();
            return $this->responseWithSuccess(___('alert.deleted_successfully'), []);
        } catch (\Throwable $th) {
            DB::rollBack();
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    public function bulkStatus(array $ids, int $status)
    {
        try {
            $this->program->whereIn('id', $ids)->update(['status' => $status]);
            return $this->responseWithSuccess(___('alert.updated_successfully'), []);
        } catch (\Throwable $th) {
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    /** Sets one of a Resource's 4 visibility/download switches for EVERY
     *  Resource across one or more whole courses at once - a Resource can
     *  be owned by a lesson, a Module, or a Unit (see ProgramClassMaterial::
     *  resolveProgram()), so all three owner columns are covered, not just
     *  lesson-level ones. The alternative to opening each course's own
     *  Units & Modules page and using its per-lesson/per-module bulk
     *  buttons (see ProgramClassMaterialController::bulkSetVisibility())
     *  one course at a time. Turning a switch on/off here only changes
     *  whether a Resource is OFFERED at all - a student still only ever
     *  sees it if they're enrolled in that course, and staff only if
     *  they're assigned to teach it, exactly as the per-resource toggle
     *  already works; this never touches enrollment/assignment itself. */
    public function bulkResourceVisibility(array $programIds, string $field, bool $value): array
    {
        try {
            $column = ProgramClassMaterial::visibilityColumn($field);

            $classIds  = ProgramClass::whereIn('program_id', $programIds)->pluck('id');
            $unitIds   = ProgramUnit::whereIn('program_id', $programIds)->pluck('id');
            $moduleIds = ProgramModule::whereIn('program_unit_id', $unitIds)->pluck('id');

            $count = ProgramClassMaterial::where(function ($q) use ($classIds, $moduleIds, $unitIds) {
                $q->whereIn('program_class_id', $classIds)
                    ->orWhereIn('program_module_id', $moduleIds)
                    ->orWhereIn('program_unit_id', $unitIds);
            })->update([$column => $value]);

            // A lesson's own Quiz/Project/Worksheet/Assignment are a
            // separate student-visibility switch each (ProgramClass::
            // quiz_visible etc. - see isGradableVisible()), not a Resource
            // row, so "Hide/Show all from students" only covered uploaded
            // Materials and left these still showing. Field 'students' is
            // the only one of the 4 with a matching column here - staff
            // always see every lesson's quiz/project/worksheet/assignment
            // regardless (that's an editing view, not gated the same way).
            if ($field === 'students') {
                ProgramClass::whereIn('id', $classIds)->update([
                    'quiz_visible'       => $value,
                    'project_visible'    => $value,
                    'worksheet_visible'  => $value,
                    'assignment_visible' => $value,
                ]);
            }

            return $this->responseWithSuccess($count . ' resource(s) updated across ' . count($programIds) . ' course(s).', []);
        } catch (\Throwable $th) {
            return $this->responseWithError(___('alert.something_went_wrong_please_try_again'), []);
        }
    }

    private function fill(Program $row, $request): void
    {
        $row->program_category_id = $request->program_category_id;
        $row->program_focus_id    = $request->program_focus_id ?: null;
        $row->classes_id          = $request->classes_id ?: null;
        $row->section_id          = $request->section_id ?: null;
        $row->subject_id          = $request->subject_id ?: null;
        $row->title               = $request->title;
        $row->badge               = $request->badge;
        $row->course_type         = $request->course_type ?: null;
        $row->status_label        = $request->status_label ?: null;
        $row->description         = $request->description;
        $row->age_range           = $request->age_range;
        $row->grade               = $request->grade;
        $row->skill_level         = $request->skill_level ?: null;
        $row->lessons             = $request->lessons;
        $row->classes_per_week    = $request->classes_per_week ?: null;
        $row->class_days          = $request->class_days ? implode(', ', (array) $request->class_days) : null;
        $row->class_time          = $this->formatTimeRange($request->class_time_start, $request->class_time_end);
        $row->duration            = $request->duration;
        $row->start_date          = $request->start_date ?: null;
        $row->end_date            = $request->end_date ?: null;
        $row->enrolled            = $request->enrolled;
        $row->price               = $request->price;
        $row->accent              = $request->accent ?: 'teal';
        $row->image_url           = $request->image_url;
        $row->detail_image_url    = $request->detail_image_url;
        $this->fillVideo($row, $request);
        $row->meta_description    = $request->meta_description;
        $row->overview            = $this->linesToArray($request->overview);
        $row->highlights          = $this->linesToArray($request->highlights);
        $row->course_objectives         = $request->course_objectives ?: null;
        $row->course_learning_outcomes  = $this->linesToArray($request->course_learning_outcomes);
        $row->format              = $request->format;
        $row->sort_order          = (int) $request->sort_order;
        $row->status              = $request->status;
    }

    /** Link only, deliberately no file upload option (keeps the database
     *  light) - blank leaves whatever video_url was already saved. */
    private function fillVideo(Program $row, $request): void
    {
        if ($request->filled('video_url')) {
            $row->video_url = trim((string) $request->video_url);
        }
    }

    /** The Class time picker submits two 24h HH:MM values; this composes
     *  them into the same plain display string ("4:00 PM to 5:00 PM") the
     *  class_time column has always held, so nothing downstream needs to
     *  know the picker exists. */
    private function formatTimeRange(?string $start, ?string $end): ?string
    {
        $format = fn ($t) => $t ? \Carbon\Carbon::createFromFormat('H:i', $t)->format('g:i A') : null;
        $startFmt = $format($start);
        $endFmt   = $format($end);

        if ($startFmt && $endFmt) {
            return "{$startFmt} to {$endFmt}";
        }
        return $startFmt ?: $endFmt;
    }

    /** Fills in this program's fields from one CSV row (header row +
     *  exactly one data row, since this is one program's own info sheet,
     *  not a list) - the original 14 content fields (title, badge,
     *  description, age range, grade, lessons, duration, format, meta
     *  description, overview paragraphs, highlights, course objectives,
     *  course learning outcomes, course_type) always worked this way, and
     *  that file keeps working unchanged. 09 Program CSV Import Brief, P2:
     *  this same upload now ALSO accepts every other column from section 3
     *  (category, focus_area, skill_level, status_label, published,
     *  teachers, weeks/total_classes/class_minutes/classes_per_week,
     *  class_days, class_time_start/end, start_date/end_date,
     *  enrolment_note, accent, image_url, price, price_amount, and the
     *  admin-only complexity_factor/level_factor/teacher_pay_total/
     *  break_even_students) via ProgramCsvImportService - see that class
     *  for the validation rules. A blank cell leaves that field as it
     *  already is, whether it's one of the original 14 or one of the new
     *  ones, so a CSV with only some columns filled in is always safe to
     *  upload. A column with an invalid value (e.g. an unknown category)
     *  is skipped and reported, without blocking the other valid columns
     *  from being applied.
     *  @return array{status:bool,message:string} */
    public function importInfoCsv($file, int $id): array
    {
        $row = $this->program->find($id);
        if (!$row) {
            return $this->responseWithError(___('alert.not_found'), []);
        }

        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return $this->responseWithError('That file has no header row - nothing was imported.', []);
        }
        $data = fgetcsv($handle);
        fclose($handle);
        if (!$data) {
            return $this->responseWithError('That file has no data row below the header - nothing was imported.', []);
        }

        $colIndex = [];
        foreach ($header as $i => $h) {
            $colIndex[strtolower(trim((string) $h))] = $i;
        }
        $get = function (string $col) use ($data, $colIndex): string {
            $i = $colIndex[$col] ?? null;
            return ($i !== null && isset($data[$i])) ? trim((string) $data[$i]) : '';
        };

        try {
            $plainFields = [
                'title', 'badge', 'description', 'age_range', 'grade',
                'lessons', 'duration', 'format', 'meta_description', 'course_objectives',
            ];
            foreach ($plainFields as $field) {
                $value = $get($field);
                if ($value !== '') {
                    $row->{$field} = $value;
                }
            }

            $listFields = ['overview', 'highlights', 'course_learning_outcomes'];
            foreach ($listFields as $field) {
                $value = $get($field);
                if ($value !== '') {
                    $row->{$field} = array_values(array_filter(array_map('trim', explode('|', $value)), 'strlen'));
                }
            }

            // "Short Course" / "Academic Curriculum" (however the source
            // tool capitalises/spaces it) -> the same slug Program::
            // COURSE_TYPES keys on.
            $courseType = $get('course_type');
            if ($courseType !== '') {
                $slug = strtolower(str_replace(' ', '_', trim($courseType)));
                if (array_key_exists($slug, \App\Models\WebsiteSetup\Program::COURSE_TYPES)) {
                    $row->course_type = $slug;
                }
            }

            // P2: the rest of section 3's columns, if this file has them -
            // an old 14-column file simply has none of these cells, so
            // every one of these is a no-op for it.
            $cells = $this->csvImport->rowToCells($header, $data);
            $parsed = $this->csvImport->parseRow($cells, $row);
            // 'title' and the 14 content/course_type fields above are
            // already handled (and were already part of the original
            // importer) - drop them here so they aren't double-applied,
            // and so a title error from parseRow() (required/[SAMPLE]) is
            // reported without blocking the fields above, which this
            // route's own $id already made unambiguous.
            foreach (array_merge($plainFields, $listFields, ['course_type', 'title']) as $already) {
                unset($parsed['attrs'][$already], $parsed['errors'][$already]);
            }

            foreach ($parsed['attrs'] as $field => $value) {
                $row->{$field} = $value;
            }
            $row->save();

            if ($parsed['teacherIds'] !== null) {
                $row->teachers()->sync($parsed['teacherIds']);
            }
            if ($parsed['internal']) {
                $cost = $row->internalCost ?: new \App\Models\WebsiteSetup\ProgramInternalCost(['program_id' => $row->id]);
                foreach ($parsed['internal'] as $field => $value) {
                    $cost->{$field} = $value;
                }
                $cost->program_id = $row->id;
                $cost->save();
            }

            $message = 'Course info imported.';
            $updatedColumns = array_merge(array_keys($parsed['attrs']), $parsed['teacherIds'] !== null ? ['teachers'] : [], array_keys($parsed['internal']));
            if ($updatedColumns) {
                $message .= ' Updated: ' . implode(', ', $updatedColumns) . '.';
            }
            if ($parsed['errors']) {
                $message .= ' Skipped (fix and re-upload): ' . implode(' ', $parsed['errors']) . '.';
            }

            return $this->responseWithSuccess($message, []);
        } catch (\Throwable $th) {
            return $this->responseWithError('Something went wrong: ' . $th->getMessage(), []);
        }
    }

    /** Textarea -> array: one item per non-empty line. */
    private function linesToArray($value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value), 'strlen'));
        }

        $lines = preg_split('/\r\n|\r|\n/', (string) $value);

        return array_values(array_filter(array_map('trim', $lines), 'strlen'));
    }

    private function uniqueSlug(string $title, $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'program';
        $slug = $base;
        $i    = 2;

        while (
            $this->program->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
