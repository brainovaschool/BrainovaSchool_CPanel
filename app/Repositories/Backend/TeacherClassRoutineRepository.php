<?php

namespace App\Repositories\Backend;

use App\Models\Staff\Staff;

/** The teacher-facing counterpart to StudentPanel\ClassRoutineRepository -
 *  same "days across the top, one row per course" table, but built from
 *  this staff member's own Program assignments. There is no "regular
 *  school" Class/Section/Subject section here (unlike the student's own
 *  page): that would need a teacher_id link on class_routine_childrens
 *  that was never actually built, and the only real link - the legacy
 *  SubjectAssign screen - isn't used anymore (confirmed with the admin),
 *  so Programs is the only assignment source for teachers. */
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
            $data['subjectRows'] = collect();

            return $data;
        } catch (\Throwable $th) {
            return false;
        }
    }

    /** Website Setup > Programs courses this staff member teaches
     *  (Program::teachers()) - same source ProgramCourseHubController's
     *  "My Courses" and DashboardRepository's "My Assigned Subjects"
     *  widget use, so this stays in step with both. */
    public function courseRows(?Staff $staff)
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
}
