<?php

namespace App\Models\WebsiteSetup;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The "big picture" layer above Module for a Program Class course:
 *  Program -> Unit -> Module -> Lesson. Scoped directly to a Program
 *  (unlike Class Content's class_content_units, which needs a session/
 *  classes/section/subject link) - no review workflow of its own, same
 *  reasoning as that table: it's an organisational label. */
class ProgramUnit extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'outcomes' => 'array',
        'keywords' => 'array',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    /** Null for a 'short_course' program (and for any unit on an
     *  'academic_curriculum' program that hasn't been assigned to a Term
     *  yet) - see Program::course_type. */
    public function term(): BelongsTo
    {
        return $this->belongsTo(ProgramTerm::class, 'program_term_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(ProgramModule::class, 'program_unit_id')->orderBy('sort_order');
    }

    /** A Resource attached to this Unit itself (e.g. "Unit 1 test",
     *  "Final assessment") rather than to one of its Lessons or Modules -
     *  see ProgramClassMaterial. */
    public function materials(): HasMany
    {
        return $this->hasMany(ProgramClassMaterial::class, 'program_unit_id')->orderBy('sort_order');
    }

    public function hasEndOfUnitProject(): bool
    {
        return (bool) $this->end_of_unit_project_title;
    }
}
