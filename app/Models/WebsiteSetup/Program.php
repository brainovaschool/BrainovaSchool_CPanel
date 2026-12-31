<?php

namespace App\Models\WebsiteSetup;

use App\Models\Academic\Classes;
use App\Models\Academic\Section;
use App\Models\Academic\Subject;
use App\Models\ClassContent\ClassContentModule;
use App\Models\Staff\Staff;
use App\Models\Upload;
use App\Traits\ResolvesVideoEmbed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Program extends Model
{
    use HasFactory;
    use ResolvesVideoEmbed;

    protected $guarded = ['id'];

    /** Program already has its own upload_id/upload() for the course image,
     *  and its video is link-only anyway (no file upload, to keep the
     *  database light - see hasVideo()) - point ResolvesVideoEmbed at a
     *  column/relation that doesn't exist, rather than the image's, so a
     *  course image is never mistaken for the video file. */
    protected function videoEmbedUploadIdField(): string
    {
        return 'video_upload_id';
    }

    protected function videoEmbedUploadRelation(): string
    {
        return 'videoUpload';
    }

    protected $casts = [
        'overview'                 => 'array',
        'highlights'               => 'array',
        'course_learning_outcomes' => 'array',
        'start_date'               => 'date',
        'end_date'                 => 'date',
    ];

    /** The fixed set of lifecycle stages a program can show as its status
     *  pill - kept to a short list so each one has a predictable colour,
     *  rather than free text like "badge" (a different field - that one's
     *  the subject/provider label, e.g. "Maths" or "CODENOVA"). */
    public const STATUS_LABELS = [
        'ongoing'     => 'Ongoing',
        'upcoming'    => 'Upcoming',
        'coming_soon' => 'Coming Soon',
        'enrolling'   => 'Enrolling',
    ];

    public function getStatusLabelTextAttribute(): ?string
    {
        return self::STATUS_LABELS[$this->status_label] ?? null;
    }

    /** 1/2/3, set from the Program edit form's "Level" field. */
    public const SKILL_LEVELS = [
        1 => 'Beginner',
        2 => 'Intermediate',
        3 => 'Advance',
    ];

    public function getSkillLevelTextAttribute(): ?string
    {
        return self::SKILL_LEVELS[$this->skill_level] ?? null;
    }

    public function category()
    {
        return $this->belongsTo(ProgramCategory::class, 'program_category_id', 'id');
    }

    public function focus()
    {
        return $this->belongsTo(ProgramFocus::class, 'program_focus_id', 'id');
    }

    public function upload()
    {
        return $this->belongsTo(Upload::class, 'upload_id', 'id');
    }

    /** The optional, richer image shown on this program's own public Course
     *  Details page - see getDetailImageAttribute(). */
    public function detailUpload()
    {
        return $this->belongsTo(Upload::class, 'detail_upload_id', 'id');
    }

    public function hasVideo(): bool
    {
        return (bool) $this->video_url;
    }

    /** Course Details' right sidebar only shows the video for Academics
     *  Boost / Beyond Academics / Beyond Screens for now - Homeschooling
     *  is left out deliberately (see ProgramCategory's `key` column). */
    public function showsVideo(): bool
    {
        return $this->hasVideo() && $this->category?->key !== 'homeschooling';
    }

    /** The fixed accent-colour choices the Program form's "Accent Colour"
     *  dropdown offers (_form.blade.php) - single source of truth so the
     *  09 Program CSV Import Brief's importer validates a row's `accent`
     *  cell against the exact same list instead of a second hardcoded
     *  copy of it. */
    public const ACCENTS = ['teal', 'ocean', 'amber', 'indigo', 'violet', 'rose', 'coral', 'slate'];

    /** Admin-only pricing internals (complexity_factor, level_factor,
     *  teacher_pay_total, break_even_students) set by the CSV/package
     *  importer - see ProgramInternalCost's own doc comment for why these
     *  live in a separate table. Never eager-loaded by any public
     *  controller. */
    public function internalCost()
    {
        return $this->hasOne(ProgramInternalCost::class, 'program_id', 'id');
    }

    /** Which staff teach this program - set from the Program edit form. */
    public function teachers()
    {
        return $this->belongsToMany(Staff::class, 'staff_program_enrollments', 'program_id', 'staff_id');
    }

    /** Which students are enrolled in this program - set from the Program
     *  edit form's "Students" field. The real student list Progress &
     *  Report is built on. */
    public function students()
    {
        return $this->belongsToMany(\App\Models\StudentInfo\Student::class, 'student_program_enrollments', 'program_id', 'student_id');
    }

    /** Optional - the real academic Class/Section/Subject this program is
     *  taught under, set from the Program edit form's "Link to Class
     *  Content" fields. Null until someone sets it; the Course Details
     *  block shows a "not linked yet" state for any program without one. */
    public function classes()
    {
        return $this->belongsTo(Classes::class, 'classes_id', 'id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id', 'id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id', 'id');
    }

    public function isLinkedToClassContent(): bool
    {
        return (bool) ($this->classes_id && $this->section_id && $this->subject_id);
    }

    /** Approved modules (with their lessons) for this program's linked
     *  Class/Section/Subject - what Course Details actually renders. Empty
     *  if the program isn't linked yet. */
    public function contentModules()
    {
        if (!$this->isLinkedToClassContent()) {
            return collect();
        }

        return ClassContentModule::approved()
            ->where('classes_id', $this->classes_id)
            ->where('section_id', $this->section_id)
            ->where('subject_id', $this->subject_id)
            ->with(['lessons.materials', 'lessons.activities', 'lessons.outcomes', 'lessons.homeworks'])
            ->orderBy('sort_order')
            ->get();
    }

    /** The newer, simpler way to add a course's classes (materials, PPTs,
     *  activities, outcomes, project, quiz) - a teacher fills these in
     *  directly against the Program, no Class/Section/Subject link
     *  required, unlike Class Content. */
    public function programClasses()
    {
        return $this->hasMany(ProgramClass::class, 'program_id')->orderBy('sort_order');
    }

    /** Scheduled live class sessions (meeting link + date/time) - see
     *  ProgramLiveClassController. Shown on Course Details and read from
     *  the student dashboard for this program's enrolled students. */
    public function liveClasses()
    {
        return $this->hasMany(ProgramLiveClass::class, 'program_id')->orderBy('starts_at');
    }

    /** Program Class's optional Unit grouping (Unit -> Module -> Lesson) -
     *  empty for any program that hasn't been organised into units yet, in
     *  which case its programClasses() render flat, exactly as before. For
     *  an 'academic_curriculum' program these normally sit under a Term
     *  instead (see terms()) - this still returns every unit regardless of
     *  whether it has a program_term_id, so existing flat rendering for a
     *  'short_course' program (which never has terms) is unaffected. */
    public function units()
    {
        return $this->hasMany(ProgramUnit::class, 'program_id')->orderBy('sort_order');
    }

    public const COURSE_TYPE_SHORT    = 'short_course';
    public const COURSE_TYPE_ACADEMIC = 'academic_curriculum';
    public const COURSE_TYPES = [
        self::COURSE_TYPE_SHORT    => 'Short course',
        self::COURSE_TYPE_ACADEMIC => 'Academic curriculum',
    ];

    public function isAcademicCurriculum(): bool
    {
        return $this->course_type === self::COURSE_TYPE_ACADEMIC;
    }

    /** An academic curriculum's fixed 6 Terms, each with its own Units
     *  underneath - empty/irrelevant for a 'short_course' program. */
    public function terms()
    {
        return $this->hasMany(ProgramTerm::class, 'program_id')->orderBy('sort_order');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    /** Resolved image path: uploaded file first, then external URL. */
    public function getImageAttribute()
    {
        if ($this->upload && $this->upload->path) {
            return globalAsset($this->upload->path, '1200X800.webp');
        }

        return $this->image_url ?: null;
    }

    /** Resolved Course Details-only image: its own uploaded file first,
     *  then its own external URL, then the regular card image above - so
     *  Course Details looks exactly as it does today until someone
     *  actually uploads a detail image for this program. */
    public function getDetailImageAttribute()
    {
        if ($this->detailUpload && $this->detailUpload->path) {
            return globalAsset($this->detailUpload->path, '1200X800.webp');
        }

        return $this->detail_image_url ?: $this->image;
    }
}
