<?php

namespace App\Models\WebsiteSetup;

use App\Models\BaseModel;
use App\Models\Staff\Staff;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class ProgramClass extends BaseModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'submitted_at'            => 'datetime',
        'coordinator_reviewed_at' => 'datetime',
        'approved_at'             => 'datetime',
        'project_visible'         => 'boolean',
        'quiz_visible'            => 'boolean',
        'worksheet_visible'       => 'boolean',
        'assignment_visible'      => 'boolean',
    ];

    public const DRAFT               = 'draft';
    public const SUBMITTED           = 'submitted';
    public const CHANGES_REQUESTED   = 'changes_requested';
    public const COORDINATOR_REVIEWED = 'coordinator_reviewed';
    public const APPROVED            = 'approved';

    public const REVIEW_STATUSES = [
        self::DRAFT                => 'Draft',
        self::SUBMITTED            => 'Submitted for review',
        self::CHANGES_REQUESTED    => 'Changes requested',
        self::COORDINATOR_REVIEWED => 'Reviewed — awaiting admin approval',
        self::APPROVED             => 'Approved — live on Course Details',
    ];

    public function scopeApproved($query)
    {
        return $query->where('review_status', self::APPROVED);
    }

    public function isApproved(): bool
    {
        return $this->review_status === self::APPROVED;
    }

    public function isEditableByTeacher(): bool
    {
        return in_array($this->review_status, [self::DRAFT, self::CHANGES_REQUESTED], true);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    /** Null until an admin/teacher assigns this lesson to a Module on the
     *  Units & Modules screen - every lesson that predates that screen, or
     *  simply hasn't been organised yet, stays null and renders flat. */
    public function module(): BelongsTo
    {
        return $this->belongsTo(ProgramModule::class, 'program_module_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'created_by');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'coordinator_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'approved_by');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ProgramClassMaterial::class, 'program_class_id')->orderBy('sort_order');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ProgramClassActivity::class, 'program_class_id')->orderBy('sort_order');
    }

    public function outcomes(): HasMany
    {
        return $this->hasMany(ProgramClassOutcome::class, 'program_class_id')->orderBy('sort_order');
    }

    public function marks(): HasMany
    {
        return $this->hasMany(ProgramClassMark::class, 'program_class_id');
    }

    /** A real CSV-driven, auto-graded question set attached to this
     *  lesson's quiz (see QuizEngineService) - distinct from hasQuiz(),
     *  which only means a quiz_title was set (even a plain-link quiz
     *  with no real questions has that). */
    public function quizQuestions(): HasMany
    {
        return $this->hasMany(\App\Models\QuizQuestion::class, 'program_class_id');
    }

    public function hasQuizQuestions(): bool
    {
        return isset($this->quiz_questions_count)
            ? (int) $this->quiz_questions_count > 0
            : $this->quizQuestions()->exists();
    }

    /** Whether Project/Quiz/Worksheet/Assignment has an uploaded file
     *  (vs. just a typed-in link_url, or neither) - $type is one of
     *  ProgramClassMark::TYPES. */
    public function hasFile(string $type): bool
    {
        return (bool) $this->{"{$type}_storage_key"};
    }

    /** Short-lived link that resolves to the uploaded file - only call
     *  when hasFile() is true. Same shape as
     *  ProgramClassMaterial::downloadUrl(). */
    public function fileDownloadUrl(string $type): string
    {
        return URL::temporarySignedRoute('program-class-file.download', now()->addMinutes(15), ['id' => $this->id, 'type' => $type]);
    }

    public function hasProject(): bool
    {
        return (bool) $this->project_title;
    }

    public function hasQuiz(): bool
    {
        return (bool) $this->quiz_title;
    }

    public const PENDING_SUBMITTED            = 'submitted';
    public const PENDING_COORDINATOR_REVIEWED = 'coordinator_reviewed';

    /** Whether a teacher's uploaded replacement for this Project/Quiz/
     *  Worksheet/Assignment is sitting in pending_{$type}_* awaiting review
     *  - the live {$type}_storage_key/{$type}_link_url/{$type}_description
     *  stay exactly as they are (still what everyone sees) the whole time
     *  this is true. Mirrors ProgramClassMaterial::hasPendingRevision(). */
    public function hasPendingRevision(string $type): bool
    {
        return (bool) $this->{"pending_{$type}_status"};
    }

    /** A Coordinator has already looked at this and passed it on - only
     *  Admin's decision is left. */
    public function pendingAwaitingAdminOnly(string $type): bool
    {
        return $this->{"pending_{$type}_status"} === self::PENDING_COORDINATOR_REVIEWED;
    }

    public function hasWorksheet(): bool
    {
        return (bool) $this->worksheet_title;
    }

    public function hasAssignment(): bool
    {
        return (bool) $this->assignment_title;
    }

    /** Whether this gradable item ($type is one of ProgramClassMark::TYPES)
     *  is both approved AND released to students - approving a lesson no
     *  longer implies every gradable item on it is visible, a teacher must
     *  also flip its {$type}_visible switch (default true, so existing
     *  approved items keep showing until a teacher deliberately hides one).
     *  Only for the student-facing gate - grading (gradableItems() above)
     *  must keep seeing every item regardless of release state. */
    public function isGradableVisible(string $type): bool
    {
        return $this->isApproved() && (bool) $this->{"{$type}_visible"};
    }

    /** True when $material is clearly a second copy of this lesson's own
     *  Worksheet/Assignment/Project/Quiz (e.g. a Material labelled
     *  "Classwork 1.1.1" sitting next to a Worksheet titled "Classwork" on
     *  the very same lesson) - happens because Materials and these
     *  dedicated fields are two separate places to add a resource, and
     *  whoever uploads a lesson's content sometimes fills in both for the
     *  same thing. The dedicated field already has its own download/
     *  upload-replacement/review flow (and, for a quiz, the right link for
     *  whoever's viewing it), so once a lesson has one, a matching
     *  Material is just a duplicate - never deleted, just left out of the
     *  Resources list that renders it (see _program-class-lesson.blade.php
     *  and student-panel/course-category/_lesson.blade.php). */
    public function materialDuplicatesGradableField(ProgramClassMaterial $material): bool
    {
        $label = trim(preg_replace('/\s+\d+(\.\d+)*$/', '', $material->label));
        if ($label === '') {
            return false;
        }

        if ($this->hasWorksheet() && strcasecmp($label, (string) $this->worksheet_title) === 0) {
            return true;
        }
        if ($this->hasAssignment() && strcasecmp($label, (string) $this->assignment_title) === 0) {
            return true;
        }
        if ($this->hasProject() && strcasecmp($label, (string) $this->project_title) === 0) {
            return true;
        }
        if ($this->hasQuiz() && (strcasecmp($label, (string) $this->quiz_title) === 0 || str_contains(strtolower($label), 'quiz'))) {
            return true;
        }

        return false;
    }

    /** Every gradable item this lesson actually has, keyed by
     *  ProgramClassMark::TYPE (or a Material's own gradableKey()) - title
     *  + max marks for whichever of Quiz/Project/Worksheet/Assignment
     *  were filled in, PLUS any of this lesson's own Materials a teacher
     *  has flipped to is_gradable (see ProgramClassMaterial::isGradable())
     *  - a teacher can grade Classwork, Homework, or anything else they've
     *  uploaded, not just the 4 fixed slots. Grading (this method) must
     *  keep seeing every item regardless of release state, same as the 4
     *  fixed ones - see isGradableVisible() for the student-facing gate.
     *  Empty array if the lesson has none (nothing for Progress & Report
     *  to grade). */
    public function gradableItems(): array
    {
        $items = [];
        if ($this->hasQuiz()) {
            $items[ProgramClassMark::QUIZ] = ['title' => $this->quiz_title, 'max_marks' => $this->quiz_max_marks];
        }
        if ($this->hasProject()) {
            $items[ProgramClassMark::PROJECT] = ['title' => $this->project_title, 'max_marks' => $this->project_max_marks];
        }
        if ($this->hasWorksheet()) {
            $items[ProgramClassMark::WORKSHEET] = ['title' => $this->worksheet_title, 'max_marks' => $this->worksheet_max_marks];
        }
        if ($this->hasAssignment()) {
            $items[ProgramClassMark::ASSIGNMENT] = ['title' => $this->assignment_title, 'max_marks' => $this->assignment_max_marks];
        }
        foreach ($this->materials as $material) {
            if ($material->isGradable()) {
                $items[$material->gradableKey()] = ['title' => ProgramClassMaterial::displayLabel($material->label), 'max_marks' => $material->max_marks];
            }
        }
        return $items;
    }
}
