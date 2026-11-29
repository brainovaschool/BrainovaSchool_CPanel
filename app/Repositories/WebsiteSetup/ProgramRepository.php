<?php

namespace App\Repositories\WebsiteSetup;

use App\Enums\Settings;
use App\Models\WebsiteSetup\Program;
use App\Traits\CommonHelperTrait;
use App\Traits\ReturnFormatTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProgramRepository
{
    use ReturnFormatTrait;
    use CommonHelperTrait;

    private $program;

    public function __construct(Program $program)
    {
        $this->program = $program;
    }

    public function getAll()
    {
        return $this->program->with(['category', 'focus'])
            ->orderBy('program_category_id')->orderBy('sort_order')->orderBy('title')
            ->paginate(Settings::PAGINATE);
    }

    public function show($id)
    {
        return $this->program->with(['teachers', 'students'])->find($id);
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
        $row->meta_description    = $request->meta_description;
        $row->overview            = $this->linesToArray($request->overview);
        $row->highlights          = $this->linesToArray($request->highlights);
        $row->course_objectives         = $request->course_objectives ?: null;
        $row->course_learning_outcomes  = $this->linesToArray($request->course_learning_outcomes);
        $row->format              = $request->format;
        $row->sort_order          = (int) $request->sort_order;
        $row->status              = $request->status;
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

    /** Fills in this program's own CONTENT fields - title, badge,
     *  description, age range, grade, lessons, duration, format, meta
     *  description, overview paragraphs, highlights, course objectives and
     *  course learning outcomes - from one CSV row (header row + exactly
     *  one data row, since this is one program's own info sheet, not a
     *  list). A blank cell leaves that field as it already is, so a CSV
     *  that only has some of these columns filled in is safe to upload -
     *  nothing gets blanked out by omission.
     *
     *  Deliberately does NOT touch Category/Focus Area/Teachers/Students/
     *  Link to Class Content/Status/Level/Price/Enrolment Note/Accent
     *  Colour/Image/dates/Class days/Class time - those are administrative
     *  or scheduling choices a curriculum-writing tool has no business
     *  setting, not course content.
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

            $row->save();

            return $this->responseWithSuccess('Course info imported.', []);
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
