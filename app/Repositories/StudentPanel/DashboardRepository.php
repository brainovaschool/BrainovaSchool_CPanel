<?php

namespace App\Repositories\StudentPanel;

use App\Models\Event;
use App\Models\Homework;
use App\Models\HomeworkStudent;
use App\Models\StudentInfo\Student;
use Illuminate\Support\Facades\Auth;
use App\Models\Academic\ClassRoutine;
use App\Models\Academic\SubjectAssign;
use App\Models\Academic\SubjectAssignChildren;
use App\Models\StudentInfo\SessionClassStudent;
use App\Models\StudentInfo\StudentProgramEnrollment;
use App\Models\WebsiteSetup\ProgramLiveClass;
use App\Interfaces\StudentPanel\DashboardInterface;

class DashboardRepository implements DashboardInterface
{
    public function index()
    {
        try {
            $student = Student::where('user_id', Auth::user()->id)->first();
            $classSection   = SessionClassStudent::where('session_id', setting('session'))
                            ->where('student_id', @$student->id)
                            ->first();
            
            $subjectTeacher = SubjectAssign::where('session_id', setting('session'))
                            ->where('classes_id', @$classSection->classes_id)
                            ->where('section_id', @$classSection->section_id)
                            ->first();
            $data['totalSubject']   = SubjectAssignChildren::where('subject_assign_id', @$subjectTeacher->id)
                            ->distinct('subject_id')
                            ->count();
            $data['subjects']       = SubjectAssignChildren::where('subject_assign_id', @$subjectTeacher->id)
                            ->with('subject')
                            ->get()
                            ->pluck('subject')
                            ->filter()
                            ->unique('id')
                            ->sortBy('name')
                            ->values();
            $data['totalTeacher']   = SubjectAssignChildren::where('subject_assign_id', @$subjectTeacher->id)
                            ->distinct('staff_id')
                            ->count();
            $data['totalClass']     = ClassRoutine::where('classes_id', @$classSection->classes_id)
                            ->where('section_id', @$classSection->section_id)
                            ->where('session_id', setting('session'))
                            ->count();
            $data['totalEvent']     = Event::where('session_id', setting('session'))
                            ->active()->where('date', '>=', date('Y-m-d'))
                            ->orderBy('date')
                            ->count();
            $data['events']         = Event::where('session_id', setting('session'))
                            ->active()->where('date', '>=', date('Y-m-d'))
                            ->orderBy('date')
                            ->take(5)
                            ->get();
            $data['student'] = $student;

            // The public Programs catalogue (Website Setup > Programs) linked
            // to this student's actual enrolments — a student can hold several
            // at once (e.g. a Homeschooling grade plus a Tutoring subject).
            // Filtered to active programs only, same as Course Details/Progress
            // & Report (Program::scopeActive) — an enrolment left over from a
            // program the admin since deactivated shouldn't show here as if
            // it were still a live course.
            $data['programs'] = $student
                ? StudentProgramEnrollment::where('student_id', $student->id)
                    ->whereHas('program', fn ($q) => $q->active())
                    ->with('program.category')
                    ->get()
                    ->pluck('program')
                    ->filter()
                    ->values()
                : collect();

            // Only classes scheduled against a Program this student is
            // actually enrolled in (same roster as $data['programs'] above) -
            // see ProgramLiveClassController::store() for how these get
            // created and notified. Combined with each enrolled Program's
            // own weekly class_days/class_time (set on the Program edit
            // form) via ProgramSchedule::nextOccurrence() - a program
            // doesn't need an explicit ProgramLiveClass row scheduled just
            // to show up here. Only occurrences starting within the next
            // 24 hours are included at all; 'starting_soon' flags the
            // last hour of that window for the card to highlight.
            $data['upcoming_classes'] = $this->upcomingClasses($data['programs']);

            $data['homework_total_marks'] = null;
            if ($student) {
                $sessionId = setting('session');
                $hwTable = (new Homework)->getTable();
                $hwStats = HomeworkStudent::query()
                    ->join($hwTable, $hwTable . '.id', '=', 'homework_students.homework_id')
                    ->where('homework_students.student_id', $student->id)
                    ->whereNotNull('homework_students.marks')
                    ->where($hwTable . '.session_id', $sessionId)
                    ->selectRaw('COUNT(*) as c, SUM(homework_students.marks) as sum_m')
                    ->first();
                if ($hwStats && (int) $hwStats->c > 0) {
                    $data['homework_total_marks'] = round((float) $hwStats->sum_m, 1);
                }
            }

            $data['recentNotifications'] = \App\Models\SystemNotification::recentNotifications();
            if (is_countable($data['recentNotifications'])) {
                $data['recentNotifications'] = collect($data['recentNotifications'])->take(10);
            } else {
                $data['recentNotifications'] = collect();
            }
            $data['unreadNotificationsCount'] = Auth::check() ? (int) Auth::user()->unreadNotifications()->count() : 0;

            return $data;
        } catch (\Throwable $th) {
            return false;
        }
    }

    /** Next-24-hours "Upcoming Class" entries, from two sources: real
     *  ProgramLiveClass rows (an actual meeting link for one specific
     *  session) and each enrolled Program's own recurring weekly
     *  class_days/class_time, merged and sorted by start time. Timestamps
     *  (not Carbon's diffInMinutes, whose signed-vs-absolute behaviour
     *  isn't worth relying on here) decide 'starting_soon' so it's
     *  unambiguous either way. */
    private function upcomingClasses($programs): \Illuminate\Support\Collection
    {
        $now       = \Carbon\Carbon::now();
        $windowEnd = $now->copy()->addDay();
        $entries   = collect();

        $minutesUntil = fn (\Carbon\Carbon $at) => ($at->getTimestamp() - $now->getTimestamp()) / 60;

        if ($programs->isNotEmpty()) {
            ProgramLiveClass::whereIn('program_id', $programs->pluck('id'))
                ->upcoming()
                ->with('program')
                ->get()
                ->each(function ($liveClass) use (&$entries, $now, $windowEnd, $minutesUntil) {
                    if (!$liveClass->starts_at->between($now, $windowEnd)) {
                        return;
                    }
                    $entries->push([
                        'title'         => $liveClass->title ?: ($liveClass->program->title ?? 'Live class'),
                        'subtitle'      => $liveClass->program->title ?? '',
                        'at'            => $liveClass->starts_at,
                        'join_url'      => $liveClass->meeting_link,
                        'starting_soon' => $minutesUntil($liveClass->starts_at) <= 60,
                    ]);
                });
        }

        foreach ($programs as $program) {
            $next = \App\Support\ProgramSchedule::nextOccurrence($program, $now);
            if ($next && $next->between($now, $windowEnd)) {
                $entries->push([
                    'title'         => $program->title,
                    'subtitle'      => $program->class_days,
                    'at'            => $next,
                    'join_url'      => null,
                    'starting_soon' => $minutesUntil($next) <= 60,
                ]);
            }
        }

        return $entries->sortBy('at')->take(3)->values();
    }
}
