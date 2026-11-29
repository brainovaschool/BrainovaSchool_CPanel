<?php

namespace App\Models\WebsiteSetup;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One of an "academic curriculum" program's fixed 6 Terms - see
 *  ProgramUnit's own program_term_id and Program::course_type. Only
 *  meaningful for course_type === 'academic_curriculum'; a 'short_course'
 *  program has none. */
class ProgramTerm extends Model
{
    protected $guarded = ['id'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProgramUnit::class, 'program_term_id')->orderBy('sort_order');
    }
}
