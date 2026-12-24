<?php

namespace App\Repositories\StudentPanel;

use App\Interfaces\StudentPanel\ClassRoutineInterface;
use App\Models\Academic\Classes;
use App\Models\Academic\ClassRoutine;
use App\Models\Academic\Section;
use App\Models\StudentInfo\StudentProgramEnrollment;

class ClassRoutineRepository implements ClassRoutineInterface
{
    /** Day number (matches config('site.days')) -> the 3-letter abbreviation
     *  Program's class_days checkboxes store ("Sat, Mon, Wed"). */
    private const DAY_ABBR = [
        1 => 'Sat', 2 => 'Sun', 3 => 'Mon', 4 => 'Tue', 5 => 'Wed', 6 => 'Thu', 7 => 'Fri',
    ];

    /** One combined table for the student (or their parent): days across
     *  the top, one row per enrolled course/subject down the side, each
     *  cell the 12-hour time it meets that day (blank if it doesn't) - see
     *  class-routine.blade.php. Built from two independent sources:
     *  - courseRows: enrolled Programs (Beyond Academics/Academics Boost/
     *    etc.) - Program only stores one schedule text, so the same time
     *    shows on every day it runs.
     *  - subjectRows: the "regular school" timetable (Academic > Class
     *    Routine), one row per subject, each day's own time slot - left
     *    completely empty (not shown at all) when the student has no
     *    class/section assigned or no routine built for it yet, rather
     *    than a table of blank days. */
    public function index()
    {
        try {
            $sessionClassStudent = sessionClassStudent();

            $data['className']   = Classes::where('id', @$sessionClassStudent->classes_id)->first()?->name;
            $data['sectionName'] = Section::where('id', @$sessionClassStudent->section_id)->first()?->name;
            $data['days']        = \Config::get('site.days');
            $data['courseRows']  = $this->courseRows($sessionClassStudent);
            $data['subjectRows'] = $this->subjectRows($sessionClassStudent);

            return $data;
        } catch (\Throwable $th) {
            return false;
        }
    }

    private function courseRows($sessionClassStudent)
    {
        if (!$sessionClassStudent) {
            return collect();
        }

        return StudentProgramEnrollment::where('student_id', $sessionClassStudent->student_id)
            ->whereHas('program', fn ($q) => $q->active())
            ->with('program')
            ->get()
            ->pluck('program')
            ->filter()
            ->map(function ($program) {
                $days = strtolower((string) $program->class_days);

                $schedule = [];
                foreach (self::DAY_ABBR as $dayNum => $abbr) {
                    $schedule[$dayNum] = str_contains($days, strtolower($abbr)) ? $program->class_time : null;
                }

                return ['label' => $program->title, 'schedule' => $schedule];
            })
            ->values();
    }

    private function subjectRows($sessionClassStudent)
    {
        if (!$sessionClassStudent || !$sessionClassStudent->classes_id || !$sessionClassStudent->section_id) {
            return collect();
        }

        $routines = ClassRoutine::with(['classRoutineChildren' => function ($q) {
                $q->whereHas('subject', fn ($q) => $q->active())
                    ->whereHas('classRoom', fn ($q) => $q->active())
                    ->with(['subject', 'timeSchedule']);
            }])
            ->where('classes_id', $sessionClassStudent->classes_id)
            ->where('section_id', $sessionClassStudent->section_id)
            ->where('session_id', $sessionClassStudent->session_id)
            ->get();

        $bySubject = [];
        foreach ($routines as $routine) {
            foreach ($routine->classRoutineChildren as $child) {
                if (!$child->subject || !$child->timeSchedule) {
                    continue;
                }
                $bySubject[$child->subject->name][$routine->day] =
                    \Carbon\Carbon::parse($child->timeSchedule->start_time)->format('g:i A') . ' - ' .
                    \Carbon\Carbon::parse($child->timeSchedule->end_time)->format('g:i A');
            }
        }

        return collect($bySubject)
            ->map(fn ($schedule, $subjectName) => ['label' => $subjectName, 'schedule' => $schedule])
            ->values();
    }
}
