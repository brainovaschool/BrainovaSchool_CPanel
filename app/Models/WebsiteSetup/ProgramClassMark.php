<?php

namespace App\Models\WebsiteSetup;

use App\Models\BaseModel;
use App\Models\Staff\Staff;
use App\Models\StudentInfo\Student;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class ProgramClassMark extends BaseModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'graded_at'        => 'datetime',
        'submitted_at'     => 'datetime',
        'marks'            => 'float',
        'submission_files' => 'array',
    ];

    public const QUIZ       = 'quiz';
    public const PROJECT    = 'project';
    public const WORKSHEET  = 'worksheet';
    public const ASSIGNMENT = 'assignment';

    public const TYPES = [self::QUIZ, self::PROJECT, self::WORKSHEET, self::ASSIGNMENT];

    public function isGraded(): bool
    {
        return $this->marks !== null;
    }

    public function isSubmitted(): bool
    {
        return (bool) ($this->submission_link_url || $this->submission_storage_key || !empty($this->submission_files));
    }

    /** Mirrors ProgramClassMaterial::downloadUrl() - a short-lived link
     *  that resolves to the student's uploaded submission file (via
     *  Backblaze) or their pasted link, whichever this mark has. Only
     *  for the 4 fixed Quiz/Project/Worksheet/Assignment types, which
     *  still ever have exactly one file/link - a 'material_{id}' mark's
     *  (possibly several) attachments are in submissionEntries()/
     *  submissionFileUrl() instead. */
    public function downloadUrl(): string
    {
        return URL::temporarySignedRoute('program-class-mark-submission.download', now()->addMinutes(15), ['mark' => $this->id]);
    }

    /** This mark's submission as a flat list of entries - each either
     *  {storage_key, original_filename} or {link_url} - whether it came
     *  through the old single submission_link_url/submission_storage_key
     *  pair (always exactly one entry) or the newer submission_files
     *  array a 'material_{id}' mark can have several of. Empty if nothing
     *  has been submitted yet. */
    public function submissionEntries(): array
    {
        if (!empty($this->submission_files)) {
            return $this->submission_files;
        }
        if ($this->submission_link_url || $this->submission_storage_key) {
            return [[
                'link_url'           => $this->submission_link_url,
                'storage_key'        => $this->submission_storage_key,
                'original_filename'  => $this->submission_original_filename,
            ]];
        }
        return [];
    }

    /** Short-lived link that resolves to one entry of submissionEntries()
     *  by position - what a teacher grading a 'material_{id}' mark's
     *  (possibly several) attachments clicks per file. */
    public function submissionFileUrl(int $index): string
    {
        return URL::temporarySignedRoute('program-class-mark-submission.download', now()->addMinutes(15), ['mark' => $this->id, 'index' => $index]);
    }

    public function programClass(): BelongsTo
    {
        return $this->belongsTo(ProgramClass::class, 'program_class_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'graded_by');
    }
}
