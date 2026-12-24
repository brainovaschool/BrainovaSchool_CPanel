<?php

namespace App\Models\Academic;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TimeSchedule extends BaseModel
{
    use HasFactory;

    protected $fillable = ['type','start_time','end_time'];

    public function scopeActive($query)
    {
        return $query->where('status', \App\Enums\Status::ACTIVE);
    }

    public function scopeClass($query)
    {
        return $query->where('type', 1);
    }

    public function scopeExam($query)
    {
        return $query->where('type', 2);
    }

    public function classRoutineChildrens(): HasMany
    {
        return $this->hasMany(ClassRoutineChildren::class, 'time_schedule_id', 'id');
    }

    public function classRoutineChildren(): HasOne
    {
        return $this->hasOne(ClassRoutineChildren::class, 'time_schedule_id', 'id');
    }

    /** Every exam-routine slot (class/section/subject, via ExamRoutine)
     *  booked against this time slot - the Time Schedule index page's
     *  "Used in" column reads from this for type=Exam rows. */
    public function examRoutineChildrens(): HasMany
    {
        return $this->hasMany(ExamRoutineChildren::class, 'time_schedule_id', 'id');
    }

    /** Deduped class/section/subject combos currently booked against this
     *  time slot - via Class Routine for a Class slot, Exam Routine for an
     *  Exam slot. A shared bell-schedule entry can be used by many
     *  class+section+subject combos (on different days), or none yet if it
     *  isn't in any routine - callers should show that as empty, not a
     *  broken row. Expects classRoutineChildrens.classRoutine.class/.section
     *  (or examRoutineChildrens.class/.section) + ...subject eager-loaded;
     *  this does not query. */
    public function usedIn()
    {
        $children = $this->type == 2 ? $this->examRoutineChildrens : $this->classRoutineChildrens;

        return $children
            ->map(function ($child) {
                $class   = $this->type == 2 ? $child->class : $child->classRoutine?->class;
                $section = $this->type == 2 ? $child->section : $child->classRoutine?->section;

                return [
                    'class'   => $class->name ?? null,
                    'section' => $section->name ?? null,
                    'subject' => $child->subject->name ?? null,
                ];
            })
            ->filter(fn ($row) => $row['class'] || $row['section'] || $row['subject'])
            ->unique(fn ($row) => implode('|', $row))
            ->values();
    }
}
