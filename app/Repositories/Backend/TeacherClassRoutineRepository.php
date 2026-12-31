<?php

namespace App\Repositories\Backend;

use App\Models\Academic\ClassRoutine;
use App\Models\Staff\Staff;

/** The teacher-facing counterpart to StudentPanel\ClassRoutineRepository -
 *  same combined "days across the top, one row per course/subject" table,
 *  but built from this staff member's own assignments instead of one
 *  student's. A teacher (unlike a student) can hold several class/section
 *  pairs at once for the same subject name, so subjectRows() keys each row
 *  by class+section+subject rather than subject name alone, and labels it
 *  "Subject — Class (Section)" to tell them apart. */
class TeacherClassRoutineRepository
{
    /** Day number (matches config('site.days')) -> the 3-letter abbreviation
     *  Program's class_days checkboxes store ("Sat, Mon, Wed"). */
    private const DAY_ABBR = [
        1 => 'Sat', 2 => 'Sun', 3 => 'Mon', 4 => 'Tue', 5 => 'Wed', 6 => 'Thu', 7 => 'Fri',
    ];

    public function index()
    {
        try {
            $staff = auth()->user()->staff;

            $data['className']   = null;
            $data['sectionName'] = null;
            $data['days']        = \Config::get('site.days');
            $data['courseRows']  = $this->courseRows($staff);
            $data['subjectRows'] = $this->subjectRows($staff);

            return $data;
        } catch (\Throwable $th) {
            return false;
        }
    }

    /** Website Setup > Programs courses this staff member teaches
     *  (Program::teachers()) - same source ProgramCourseHubController's
     *  "My Courses" and DashboardRepository's "My Assigned Subjects"
     *  widget use, so this stays in step with both. */
    private function courseRows(?Staff $staff)
    {
        if (!$staff) {
            return collect();
        }

        return $staff->programs()->active()->get()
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

    /** The "regular school" timetable (Academic > Class Routine) - every
     *  slot across every class/section where ClassRoutineChildren.teacher_id
     *  is this staff member, for the current session. */
    private function subjectRows(?Staff $staff)
    {
        if (!$staff) {
            return collect();
        }

        $routines = ClassRoutine::with(['class', 'section', 'classRoutineChildren' => function ($q) use ($staff) {
                $q->where('teacher_id', $staff->id)
                    ->whereHas('subject', fn ($q) => $q->active())
                    ->whereHas('classRoom', fn ($q) => $q->active())
                    ->with('subject', 'timeSchedule');
            }])
            ->whereHas('classRoutineChildren', fn ($q) => $q->where('teacher_id', $staff->id))
            ->where('session_id', setting('session'))
            ->get();

        $bySlot = [];
        foreach ($routines as $routine) {
            foreach ($routine->classRoutineChildren as $child) {
                if (!$child->subject || !$child->timeSchedule) {
                    continue;
                }

                $key = $routine->classes_id . '-' . $routine->section_id . '-' . $child->subject_id;
                if (!isset($bySlot[$key])) {
                    $labelParts = array_filter([
                        $child->subject->name,
                        $routine->class || $routine->section
                            ? '— ' . trim(($routine->class->name ?? '') . ' (' . ($routine->section->name ?? '') . ')', ' ()')
                            : null,
                    ]);
                    $bySlot[$key] = ['label' => implode(' ', $labelParts), 'schedule' => []];
                }

                $bySlot[$key]['schedule'][$routine->day] =
                    \Carbon\Carbon::parse($child->timeSchedule->start_time)->format('g:i A') . ' - ' .
                    \Carbon\Carbon::parse($child->timeSchedule->end_time)->format('g:i A');
            }
        }

        return collect(array_values($bySlot));
    }
}
