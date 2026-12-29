<?php

namespace App\Models\WebsiteSetup;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class ProgramClassMaterial extends BaseModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_visible'              => 'boolean',
        'visible_to_staff'        => 'boolean',
        'allow_download'          => 'boolean',
        'allow_download_staff'    => 'boolean',
        'is_gradable'             => 'boolean',
        'max_marks'               => 'float',
        'pending_submitted_at'    => 'datetime',
        'pending_coordinator_reviewed_at' => 'datetime',
    ];

    public const PENDING_SUBMITTED            = 'submitted';
    public const PENDING_COORDINATOR_REVIEWED = 'coordinator_reviewed';

    /** How a Resources-list label/title should actually be shown - never
     *  changes what's stored, only what's displayed. Strips a trailing
     *  lesson-number suffix like " 1.1.1" (the lesson's own number badge
     *  already shows it, so repeating it on every resource was just
     *  noise), and normalises a plain "Slides"/"Slides (PowerPoint)" label
     *  to "Presentation", the name used everywhere else on the page. */
    public static function displayLabel(?string $label): string
    {
        $label = trim(preg_replace('/\s+\d+(\.\d+)*$/', '', (string) $label));
        if (preg_match('/^slides(\s*\(.*\))?$/i', $label)) {
            return 'Presentation';
        }
        return $label;
    }

    /** A Resource belongs to exactly one of these three - whichever owner
     *  column (program_class_id/program_module_id/program_unit_id) is set
     *  on this row decides which. Enforced in code (quickAdd() etc.), not
     *  a DB constraint, same as every other "one of several owners"
     *  column already in this app. */
    public function programClass(): BelongsTo
    {
        return $this->belongsTo(ProgramClass::class, 'program_class_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ProgramModule::class, 'program_module_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProgramUnit::class, 'program_unit_id');
    }

    /** The Program this Resource ultimately belongs to, however it's
     *  attached - used for authorization (is this admin/teacher allowed to
     *  manage it) wherever a material's owner type doesn't matter. */
    public function resolveProgram(): ?Program
    {
        if ($this->program_class_id) {
            return $this->programClass?->program;
        }
        if ($this->program_module_id) {
            return $this->module?->unit?->program;
        }
        if ($this->program_unit_id) {
            return $this->unit?->program;
        }
        return null;
    }

    /** The one place the "students/staff/download/download_staff" field
     *  name used throughout the Resources UI (checkboxes, bulk buttons)
     *  maps to its real column - shared by ProgramClassMaterialController
     *  (single-resource toggle, lesson/module bulk) and ProgramRepository
     *  (whole-course bulk from the Programs list), so the mapping can
     *  never drift between the two. */
    public static function visibilityColumn(?string $field): string
    {
        return match ($field) {
            'staff'          => 'visible_to_staff',
            'download'       => 'allow_download',
            'download_staff' => 'allow_download_staff',
            default          => 'is_visible',
        };
    }

    /** is_visible means "visible to students" (the name predates
     *  visible_to_staff below, kept as-is to avoid a disruptive column
     *  rename) - hidden from students via the toggle on this resource
     *  without deleting it. An admin always sees it either way. */
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    /** "Visible to teacher & coordinator" - the other, independent
     *  audience. A resource can be shown to staff but not students (e.g.
     *  Teacher Notes), or hidden from everyone but admin, or both/neither. */
    public function scopeVisibleToStaff($query)
    {
        return $query->where('visible_to_staff', true);
    }

    /** Mirrors ClassContentMaterial::downloadUrl() - a short-lived link that
     *  resolves to the uploaded file (via Backblaze) or the plain pasted
     *  link, whichever this material has. */
    public function downloadUrl(): string
    {
        return URL::temporarySignedRoute('program-class-material.download', now()->addMinutes(15), ['material' => $this->id]);
    }

    public function pendingSubmitter(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Staff\Staff::class, 'pending_submitted_by');
    }

    public function pendingCoordinator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Staff\Staff::class, 'pending_coordinator_id');
    }

    /** Whether a teacher's uploaded replacement is sitting here awaiting
     *  review - the live storage_key/url/description stay exactly as they
     *  are (still what students see) the whole time this is true. */
    public function hasPendingRevision(): bool
    {
        return (bool) $this->pending_status;
    }

    /** A Coordinator has already looked at this and passed it on - only
     *  Admin's decision is left. Used to label the review queue, not to
     *  gate anything (Admin can always decide regardless of this). */
    public function pendingAwaitingAdminOnly(): bool
    {
        return $this->pending_status === self::PENDING_COORDINATOR_REVIEWED;
    }

    /** Whether a teacher has turned this specific resource into a gradable
     *  one - see ProgramClass::gradableItems(), which folds this in under
     *  gradableKey() alongside the 4 fixed Project/Quiz/Worksheet/
     *  Assignment slots. Independent of is_visible/visible_to_staff - a
     *  resource can be made gradable before it's released to students. */
    public function isGradable(): bool
    {
        return (bool) $this->is_gradable;
    }

    /** This resource's key in ProgramClass::gradableItems() and every
     *  ProgramClassMark row for it (assessment_type) - 'material_{id}'
     *  rather than one of the 4 fixed type strings, so an arbitrary
     *  Material can be graded the same way without a dedicated column
     *  per resource. */
    public function gradableKey(): string
    {
        return 'material_' . $this->id;
    }
}
