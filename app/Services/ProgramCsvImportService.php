<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Staff\Staff;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use App\Models\WebsiteSetup\ProgramFocus;
use App\Models\WebsiteSetup\ProgramInternalCost;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Shared row parsing/applying for the 09 Program CSV Import Brief - one
 *  CSV row (or one program.csv row inside a course package zip) = one
 *  whole program. Used by:
 *   - ProgramRepository::importInfoCsv() (P2 - the existing single-program
 *     /program/edit/{id} importer, extended to accept every column here,
 *     not just the original 14 content fields)
 *   - ProgramCsvImportController (P3 - the new bulk "Import programs
 *     (CSV)" page's dry-run preview + confirm, and P6's course package
 *     import)
 *
 *  Column rules are exactly section 3 of the brief: a blank cell means
 *  "leave as is" on update and "default" on create; category/focus_area/
 *  teachers/accent/status_label must match an existing record EXACTLY
 *  (trim only, case-sensitive) or the row errors on that column;
 *  class_days accepts any case; title matching elsewhere is case-
 *  insensitive, but that's done by the CALLER (which already has the
 *  existing Program to update, or null to create one) - this class never
 *  looks programs up by title itself. Never invents a value for a blank
 *  cell - no default price, date, teacher etc. is ever synthesised here. */
class ProgramCsvImportService
{
    /** Every column this importer understands, in the order the brief's
     *  section 3 table lists them - documents the downloadable template
     *  header (public/Program_Info_Template.csv, served by both
     *  ProgramController::downloadInfoSample() and the new bulk/package
     *  import pages, which link to that same route), not used for parsing
     *  itself (parsing is by header NAME, order never matters). */
    public const COLUMNS = [
        'title', 'badge', 'course_type', 'description', 'age_range', 'grade',
        'lessons', 'duration', 'format', 'meta_description', 'course_objectives',
        'overview', 'highlights', 'course_learning_outcomes',
        'category', 'focus_area', 'skill_level', 'status_label', 'published',
        'teachers',
        'weeks', 'total_classes', 'class_minutes', 'classes_per_week',
        'class_days', 'class_time_start', 'class_time_end', 'start_date', 'end_date',
        'enrolment_note', 'accent', 'image_url',
        'price', 'price_amount',
        'complexity_factor', 'level_factor', 'teacher_pay_total', 'break_even_students',
    ];

    private const CLASS_DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    /** @var Collection<int,Staff>|null lazy-loaded, same "who can teach"
     *  rule as ProgramController::teacherOptions(). */
    private ?Collection $teacherCache = null;

    /** Splits a CSV header row + one data row into a lowercased-trimmed-
     *  header => trimmed-value map, the shape every method below expects.
     *  Unknown columns are kept (and simply ignored by parseRow()), so an
     *  old 14-column file and the full 38-column file both work. */
    public function rowToCells(array $header, array $row): array
    {
        $cells = [];
        foreach ($header as $i => $h) {
            $key = strtolower(trim((string) $h));
            if ($key === '') {
                continue;
            }
            $cells[$key] = isset($row[$i]) ? trim((string) $row[$i]) : '';
        }
        return $cells;
    }

    /** @return array{title:string,errors:array<string,string>,attrs:array,
     *      teacherIds:?array,internal:array} $existing null means this row
     *      would CREATE a new program (no program matched its title yet). */
    public function parseRow(array $cells, ?Program $existing): array
    {
        $get = fn (string $col): string => $cells[$col] ?? '';
        $isCreate = !$existing;
        $errors = [];
        $attrs  = [];
        $internal = [];
        $teacherIds = null;

        $title = $get('title');
        if (stripos($title, '[SAMPLE]') === 0) {
            $errors['title'] = 'Rows whose title starts with "[SAMPLE]" are rejected.';
            return ['title' => $title, 'errors' => $errors, 'attrs' => $attrs, 'teacherIds' => $teacherIds, 'internal' => $internal];
        }
        if ($title === '') {
            // Blank is only an error when there's no existing program to
            // fall back on (a brand new row needs a title to create with -
            // title is the only column with no sensible "default"). An
            // UPDATE (existing given - whether matched by id, as in the
            // single-program importer, or by title, as in the bulk/package
            // importer) just leaves the title as it is and keeps going, the
            // same as any other blank cell.
            if ($isCreate) {
                $errors['title'] = 'title is required.';
                return ['title' => $title, 'errors' => $errors, 'attrs' => $attrs, 'teacherIds' => $teacherIds, 'internal' => $internal];
            }
        } else {
            $attrs['title'] = $title;
        }

        foreach (['badge', 'description', 'age_range', 'grade', 'lessons', 'duration', 'format', 'meta_description', 'course_objectives'] as $f) {
            $v = $get($f);
            if ($v !== '') {
                $attrs[$f] = $v;
            }
        }
        foreach (['overview', 'highlights', 'course_learning_outcomes'] as $f) {
            $v = $get($f);
            if ($v !== '') {
                $attrs[$f] = array_values(array_filter(array_map('trim', explode('|', $v)), 'strlen'));
            }
        }

        $courseType = $get('course_type');
        if ($courseType !== '') {
            $slug = strtolower(str_replace(' ', '_', $courseType));
            if (array_key_exists($slug, Program::COURSE_TYPES)) {
                $attrs['course_type'] = $slug;
            } else {
                $errors['course_type'] = "Unknown course_type \"{$courseType}\" - use short_course or academic_curriculum.";
            }
        }

        $categoryModel = $existing?->category;
        $categoryCell = $get('category');
        if ($categoryCell !== '') {
            $categoryModel = ProgramCategory::where('name', $categoryCell)->first();
            if (!$categoryModel) {
                $errors['category'] = "Unknown category \"{$categoryCell}\".";
            } else {
                $attrs['program_category_id'] = $categoryModel->id;
            }
        } elseif ($isCreate) {
            $errors['category'] = 'category is required for a new program.';
        }

        $focusCell = $get('focus_area');
        if ($focusCell !== '') {
            $focusModel = ProgramFocus::where('name', $focusCell)->first();
            if (!$focusModel) {
                $errors['focus_area'] = "Unknown focus_area \"{$focusCell}\".";
            } elseif ($categoryModel && (int) $focusModel->program_category_id !== (int) $categoryModel->id) {
                $errors['focus_area'] = "focus_area \"{$focusCell}\" does not belong to category \"{$categoryModel->name}\".";
            } else {
                $attrs['program_focus_id'] = $focusModel->id;
            }
        }

        $skillCell = $get('skill_level');
        if ($skillCell !== '') {
            if (in_array($skillCell, ['1', '2', '3'], true)) {
                $attrs['skill_level'] = (int) $skillCell;
            } else {
                $errors['skill_level'] = "skill_level must be 1, 2 or 3 - got \"{$skillCell}\".";
            }
        }

        $statusLabelCell = $get('status_label');
        if ($statusLabelCell !== '') {
            $slug = array_search($statusLabelCell, Program::STATUS_LABELS, true);
            if ($slug === false) {
                $errors['status_label'] = 'status_label must be one of: ' . implode(', ', Program::STATUS_LABELS) . " - got \"{$statusLabelCell}\".";
            } else {
                $attrs['status_label'] = $slug;
            }
        }

        $publishedRaw = $get('published');
        $publishedCell = strtolower($publishedRaw);
        if ($publishedCell !== '') {
            if (!in_array($publishedCell, ['yes', 'no'], true)) {
                $errors['published'] = "published must be yes or no - got \"{$publishedRaw}\".";
            } else {
                $attrs['status'] = $publishedCell === 'yes' ? 1 : 0;
            }
        } elseif ($isCreate) {
            // Default on create is unpublished, even though the programs
            // table's own column default is Active - never auto-publish.
            $attrs['status'] = 0;
        }

        $teachersCell = $get('teachers');
        if ($teachersCell !== '') {
            $names = array_values(array_filter(array_map('trim', explode('|', $teachersCell)), 'strlen'));
            $ids = [];
            $unknown = [];
            foreach ($names as $name) {
                $match = $this->teachers()->first(
                    fn (Staff $t) => strcasecmp(trim($t->first_name . ' ' . $t->last_name), $name) === 0
                );
                if ($match) {
                    $ids[] = $match->id;
                } else {
                    $unknown[] = $name;
                }
            }
            if ($unknown) {
                $errors['teachers'] = 'Unknown teacher(s): ' . implode(', ', $unknown) . '.';
            } else {
                $teacherIds = $ids;
            }
        }

        foreach (['weeks' => 'weeks', 'total_classes' => 'total_classes', 'class_minutes' => 'class_minutes'] as $col => $field) {
            $v = $get($col);
            if ($v !== '') {
                if (ctype_digit($v)) {
                    $attrs[$field] = (int) $v;
                } else {
                    $errors[$col] = "{$col} must be a whole number - got \"{$v}\".";
                }
            }
        }

        $cpwCell = $get('classes_per_week');
        if ($cpwCell !== '') {
            if (ctype_digit($cpwCell) && (int) $cpwCell >= 1 && (int) $cpwCell <= 14) {
                $attrs['classes_per_week'] = (int) $cpwCell;
            } else {
                $errors['classes_per_week'] = "classes_per_week must be a number from 1 to 14 - got \"{$cpwCell}\".";
            }
        }

        $daysCell = $get('class_days');
        if ($daysCell !== '') {
            $parts = array_values(array_filter(array_map('trim', explode('|', $daysCell)), 'strlen'));
            $canonical = [];
            $badDays = [];
            foreach ($parts as $part) {
                $found = null;
                foreach (self::CLASS_DAYS as $day) {
                    if (strcasecmp($day, $part) === 0) {
                        $found = $day;
                        break;
                    }
                }
                $found ? $canonical[] = $found : $badDays[] = $part;
            }
            if ($badDays) {
                $errors['class_days'] = 'Unknown class_days value(s): ' . implode(', ', $badDays) . ' - use Sun, Mon, Tue, Wed, Thu, Fri or Sat.';
            } else {
                $attrs['class_days'] = implode(', ', $canonical);
            }
        }

        $timeStart = $get('class_time_start');
        $timeEnd   = $get('class_time_end');
        $timeOk = true;
        foreach (['class_time_start' => $timeStart, 'class_time_end' => $timeEnd] as $col => $v) {
            if ($v !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) {
                $errors[$col] = "{$col} must be HH:MM in 24-hour time - got \"{$v}\".";
                $timeOk = false;
            }
        }
        if ($timeOk && ($timeStart !== '' || $timeEnd !== '')) {
            $attrs['class_time'] = $this->formatTimeRange($timeStart ?: null, $timeEnd ?: null);
        }

        $startDate = $get('start_date');
        $endDate   = $get('end_date');
        $datesOk = true;
        foreach (['start_date' => $startDate, 'end_date' => $endDate] as $col => $v) {
            if ($v !== '') {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && \DateTime::createFromFormat('Y-m-d', $v) !== false) {
                    $attrs[$col] = $v;
                } else {
                    $errors[$col] = "{$col} must be YYYY-MM-DD - got \"{$v}\".";
                    $datesOk = false;
                }
            }
        }
        if ($datesOk && $startDate !== '' && $endDate !== '' && $endDate < $startDate) {
            $errors['end_date'] = 'end_date must be on or after start_date.';
        }

        $enrolCell = $get('enrolment_note');
        if ($enrolCell !== '') {
            $attrs['enrolled'] = $enrolCell;
        }

        $accentCell = $get('accent');
        if ($accentCell !== '') {
            if (in_array($accentCell, Program::ACCENTS, true)) {
                $attrs['accent'] = $accentCell;
            } else {
                $errors['accent'] = 'accent must be one of: ' . implode(', ', Program::ACCENTS) . " - got \"{$accentCell}\".";
            }
        }

        $imageUrl = $get('image_url');
        if ($imageUrl !== '') {
            $attrs['image_url'] = $imageUrl;
        }

        $priceCell = $get('price');
        if ($priceCell !== '') {
            $attrs['price'] = $priceCell;
        }

        $priceAmountCell = $get('price_amount');
        if ($priceAmountCell !== '') {
            if (is_numeric($priceAmountCell)) {
                $attrs['price_amount'] = $priceAmountCell;
            } else {
                $errors['price_amount'] = "price_amount must be a number - got \"{$priceAmountCell}\".";
            }
        }

        foreach (['complexity_factor', 'level_factor', 'teacher_pay_total'] as $f) {
            $v = $get($f);
            if ($v !== '') {
                if (is_numeric($v)) {
                    $internal[$f] = $v;
                } else {
                    $errors[$f] = "{$f} must be a number - got \"{$v}\".";
                }
            }
        }
        $besCell = $get('break_even_students');
        if ($besCell !== '') {
            if (ctype_digit($besCell)) {
                $internal['break_even_students'] = (int) $besCell;
            } else {
                $errors['break_even_students'] = "break_even_students must be a whole number - got \"{$besCell}\".";
            }
        }

        return [
            'title'      => $title,
            'errors'     => $errors,
            'attrs'      => $attrs,
            'teacherIds' => $teacherIds,
            'internal'   => $internal,
        ];
    }

    /** Creates or updates $existing from one parseRow() result (already
     *  checked for errors by the caller - this never validates again) and
     *  returns the saved Program. Wrap the call in a DB transaction at the
     *  call site (see ProgramCsvImportController::confirm()) so a mid-row
     *  failure never leaves a half-written program or cost row behind. */
    public function apply(array $parsed, ?Program $existing): Program
    {
        $program = $existing ?: new Program();
        foreach ($parsed['attrs'] as $key => $value) {
            $program->{$key} = $value;
        }
        if (!$program->exists) {
            $program->slug = $this->uniqueSlug($parsed['title']);
        }
        $program->save();

        if ($parsed['teacherIds'] !== null) {
            $program->teachers()->sync($parsed['teacherIds']);
        }

        if ($parsed['internal']) {
            $cost = $program->internalCost ?: new ProgramInternalCost(['program_id' => $program->id]);
            foreach ($parsed['internal'] as $key => $value) {
                $cost->{$key} = $value;
            }
            $cost->program_id = $program->id;
            $cost->save();
        }

        return $program;
    }

    /** Finds the program this row would update, by EXACT title match,
     *  trimmed and case-insensitive (brief section 3) - null means this
     *  row would create a new program. */
    public function findExisting(string $title): ?Program
    {
        return Program::whereRaw('LOWER(TRIM(title)) = ?', [mb_strtolower(trim($title))])->first();
    }

    /** Same "is a teaching staff member" rule as
     *  ProgramController::teacherOptions() - kept in sync deliberately,
     *  not reused directly, since that one lives on a controller. */
    private function teachers(): Collection
    {
        if ($this->teacherCache === null) {
            $roleIds = Role::whereJsonContains('permissions', 'class_content_create')->pluck('id');
            $this->teacherCache = Staff::active()->whereIn('role_id', $roleIds)->get();
        }
        return $this->teacherCache;
    }

    /** Same composition as ProgramRepository::formatTimeRange() - kept as
     *  its own copy rather than reusing that private method, so this
     *  service has no coupling to the repository (and vice versa). */
    private function formatTimeRange(?string $start, ?string $end): ?string
    {
        $format = fn (?string $t) => $t ? \Carbon\Carbon::createFromFormat('H:i', $t)->format('g:i A') : null;
        $startFmt = $format($start);
        $endFmt   = $format($end);
        if ($startFmt && $endFmt) {
            return "{$startFmt} to {$endFmt}";
        }
        return $startFmt ?: $endFmt;
    }

    /** Same approach as ProgramRepository::uniqueSlug() - its own copy for
     *  the same reason as formatTimeRange() above. */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'program';
        $slug = $base;
        $i = 2;
        while (Program::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
