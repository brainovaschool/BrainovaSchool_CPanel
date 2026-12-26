<?php

namespace App\Repositories;

use App\Enums\AttendanceType;
use App\Interfaces\DashboardInterface;
use App\Models\Academic\Classes;
use App\Models\Academic\ClassSetup;
use App\Models\Accounts\Expense;
use App\Models\Accounts\Income;
use App\Models\Attendance\Attendance;
use App\Models\Event;
use App\Models\Fees\FeesCollect;
use App\Models\Role;
use App\Models\Session;
use App\Models\Staff\Staff;
use App\Models\StudentInfo\ParentGuardian;
use App\Models\StudentInfo\SessionClassStudent;
use App\Models\StudentInfo\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Models\Academic\Subject;
use App\Models\Academic\SubjectAssignChildren;
use App\Models\Portal\PortalTask;

class DashboardRepository implements DashboardInterface
{
    public function index()
    {
        $sessionId = setting('session');
        $data['teacher_assigned_subjects'] = collect();
        // distinct() — a student with a secondary (short-course) enrollment
        // has 2+ rows here; this stat should still count the person once.
        $data['student'] = SessionClassStudent::where('session_id', $sessionId)->distinct('student_id')->count('student_id');
        $data['parent']  = ParentGuardian::count();
        $data['teacher'] = Staff::where('role_id',5)->count();
        $data['session'] = Session::count();

        $data['events']  = Event::where('session_id', $sessionId)->active()->where('date', '>=', date('Y-m-d'))->orderBy('date')->take(5)->get();

        $data['income']  = Income::where('session_id', $sessionId)->sum('amount');
        $data['expense'] = Expense::where('session_id', $sessionId)->sum('amount');
        $data['balance'] = $data['income'] - $data['expense'];

        $data['teacher_classes_count'] = null;
        if (Auth::check() && Auth::user()->role_id == 5 && Auth::user()->staff) {
            $staffId    = (int) Auth::user()->staff->id;
            $childTable = (new SubjectAssignChildren())->getTable();
            $data['teacher_classes_count'] = (int) SubjectAssignChildren::query()
                ->where($childTable . '.staff_id', $staffId)
                ->join('subject_assigns', 'subject_assigns.id', '=', $childTable . '.subject_assign_id')
                ->where('subject_assigns.session_id', $sessionId)
                ->selectRaw('COUNT(DISTINCT subject_assigns.classes_id) as cnt')
                ->value('cnt');

            $data['student'] = $this->countSessionStudentsForTeacherAssignments($staffId, $sessionId);
            $data['teacher_assigned_subjects'] = $this->teacherAssignedSubjectsForStaff($staffId, $sessionId);
        }

        // "Upcoming Class" for whichever Programs this staff member teaches
        // (Program::teachers(), the Website Setup > Programs assignment -
        // separate from the role_id==5/subject-assign teacher check above,
        // since a Coordinator or Admin can also be listed as a program's
        // teacher) - same next-24-hours/starting-soon rule as the student
        // dashboard's own card, see StudentPanel\DashboardRepository::
        // upcomingClasses() and App\Support\ProgramSchedule.
        $data['upcoming_classes'] = collect();
        if (Auth::check() && Auth::user()->staff) {
            $teacherPrograms = \App\Models\WebsiteSetup\Program::active()
                ->whereHas('teachers', fn ($q) => $q->where('staff.id', Auth::user()->staff->id))
                ->get();
            if ($teacherPrograms->isNotEmpty()) {
                $data['upcoming_classes'] = $this->upcomingClasses($teacherPrograms);
            }
        }

        // Same list the header bell shows — read notifications stay here
        // too (styled differently), rather than vanishing once opened.
        // Capped at 10 for the card itself; the bell's own badge counts
        // unread only, separately, not the size of this list.
        $data['recentNotifications'] = \App\Models\SystemNotification::recentNotifications();
        if (is_countable($data['recentNotifications'])) {
            $data['recentNotifications'] = collect($data['recentNotifications'])->take(10);
        } else {
            $data['recentNotifications'] = collect();
        }
        $data['unreadNotificationsCount'] = Auth::check() ? (int) Auth::user()->unreadNotifications()->count() : 0;

        return $data;
    }

    /** Same merge (real ProgramLiveClass rows + each Program's own weekly
     *  class_days/class_time) and 24-hour/1-hour-highlight window as
     *  StudentPanel\DashboardRepository::upcomingClasses() - kept as its
     *  own copy rather than a shared trait since the two repositories
     *  don't otherwise share a base class, and this is the only method
     *  that would move. */
    private function upcomingClasses($programs): \Illuminate\Support\Collection
    {
        $now       = \Carbon\Carbon::now();
        $windowEnd = $now->copy()->addDay();
        $entries   = collect();

        $minutesUntil = fn (\Carbon\Carbon $at) => ($at->getTimestamp() - $now->getTimestamp()) / 60;

        \App\Models\WebsiteSetup\ProgramLiveClass::whereIn('program_id', $programs->pluck('id'))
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

    /**
     * Distinct subjects this staff member teaches in the current session (subject assign children).
     */
    private function teacherAssignedSubjectsForStaff(int $staffId, $sessionId)
    {
        $childTable = (new SubjectAssignChildren())->getTable();
        $subjectIds = SubjectAssignChildren::query()
            ->where($childTable . '.staff_id', $staffId)
            ->join('subject_assigns', 'subject_assigns.id', '=', $childTable . '.subject_assign_id')
            ->where('subject_assigns.session_id', $sessionId)
            ->distinct()
            ->pluck($childTable . '.subject_id');

        if ($subjectIds->isEmpty()) {
            return collect();
        }

        return Subject::query()
            ->whereIn('id', $subjectIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * Students in the current session whose class/section matches a subject assignment for this staff member.
     */
    private function countSessionStudentsForTeacherAssignments(int $staffId, $sessionId): int
    {
        $pairs = $this->teacherAssignedClassSectionPairs($staffId, $sessionId);
        if ($pairs->isEmpty()) {
            return 0;
        }

        return SessionClassStudent::query()
            ->where('session_id', $sessionId)
            ->where(function ($q) use ($pairs) {
                foreach ($pairs as $p) {
                    $q->orWhere(function ($qq) use ($p) {
                        $qq->where('classes_id', $p->classes_id)->where('section_id', $p->section_id);
                    });
                }
            })
            ->count();
    }

    private function teacherAssignedClassSectionPairs(int $staffId, $sessionId)
    {
        $childTable = (new SubjectAssignChildren())->getTable();

        return SubjectAssignChildren::query()
            ->where($childTable . '.staff_id', $staffId)
            ->join('subject_assigns', 'subject_assigns.id', '=', $childTable . '.subject_assign_id')
            ->where('subject_assigns.session_id', $sessionId)
            ->selectRaw('DISTINCT subject_assigns.classes_id, subject_assigns.section_id')
            ->get();
    }

    /**
     * Distinct class IDs this staff member teaches in the session (subject assignments).
     */
    private function teacherAssignedClassIds(int $staffId, $sessionId)
    {
        $childTable = (new SubjectAssignChildren())->getTable();

        return SubjectAssignChildren::query()
            ->where($childTable . '.staff_id', $staffId)
            ->join('subject_assigns', 'subject_assigns.id', '=', $childTable . '.subject_assign_id')
            ->where('subject_assigns.session_id', $sessionId)
            ->distinct()
            ->pluck('subject_assigns.classes_id')
            ->values();
    }

    public function feesCollectionYearly() {
        $data = [];
        for($i = 1; $i <= 12; $i++) {
            $data[] = FeesCollect::where('session_id', setting('session'))->whereMonth('date', $i)->sum('amount');
        }
        return $data;
    }

    public function revenueYearly() {
        $data['income']  = [];
        $data['expense'] = [];
        $data['revenue'] = [];

        $n = 0;
        for($i = 1; $i <= date('m'); $i++) {
            $data['income'][]  = Income::where('session_id', setting('session'))->whereMonth('date', $i)->sum('amount');
            $data['expense'][] = Expense::where('session_id', setting('session'))->whereMonth('date', $i)->sum('amount');
            $data['revenue'][] = $data['income'][$n] - $data['expense'][$n];
            $n++;
        }
        return $data;
    }

    public function feesCollection() {
        for ($i = 1; $i <=  date('t'); $i++) {
            $data['collection'][] = FeesCollect::where('session_id', setting('session'))->whereMonth('date', date('m'))->whereDay('date', $i)->sum('amount');
            $data['dates'][]      = str_pad($i, 2, '0', STR_PAD_LEFT);
        }
        return response()->json($data, 200);
    }

    public function incomeExpense() {
        for ($i = 1; $i <=  date('t'); $i++) {
            $data['incomes'][]  = Income::where('session_id', setting('session'))->whereMonth('date', date('m'))->whereDay('date', $i)->sum('amount');
            $data['expenses'][] = Expense::where('session_id', setting('session'))->whereMonth('date', date('m'))->whereDay('date', $i)->sum('amount');
            $data['dates'][]    = str_pad($i, 2, '0', STR_PAD_LEFT);
        }
        return response()->json($data, 200);
    }

    public function attendance() {
        $sessionId = setting('session');
        $items = ClassSetup::active()->where('session_id', $sessionId);

        if (Auth::check() && Auth::user()->role_id == 5 && Auth::user()->staff) {
            $classIds = $this->teacherAssignedClassIds((int) Auth::user()->staff->id, $sessionId);
            $items = $classIds->isEmpty()
                ? collect()
                : $items->whereIn('classes_id', $classIds)->get();
        } else {
            $items = $items->get();
        }

        $data['classes'] = [];
        $data['present'] = [];
        $data['absent']  = [];

        $data['classes'] = [];
        foreach ($items as $key => $value) {
            $data['classes'][] = $value->class->name;
            $data['present'][] = Attendance::where('session_id', $sessionId)
                                ->where('classes_id', $value->classes_id)
                                ->whereDay('date', date('d'))
                                ->whereIn('attendance', [AttendanceType::PRESENT, AttendanceType::LATE, AttendanceType::HALFDAY])
                                ->count();
            $data['absent'][]  = Attendance::where('session_id', $sessionId)
                                ->where('classes_id', $value->classes_id)
                                ->whereDay('date', date('d'))
                                ->where('attendance', AttendanceType::ABSENT)
                                ->count();
        }
        return $data;
    }

    public function eventsCurrentMonth() {
        $events = Event::where('session_id', setting('session'))->active()->whereMonth('date', date('m'))->orderBy('date')->get();
        $data = [];
        foreach ($events as $key => $value) {
            $data[] = [
                'title' => $value->title,
                'start' => $value->date.'T'.$value->start_time,
                'end'   => $value->date.'T'.$value->end_time,
            ];
        }

        // Team Portal task deadlines, shown alongside school events — a
        // manager sees the whole team's pending work for the month, anyone
        // else just their own, so this doesn't clutter a teacher's
        // dashboard with tasks that have nothing to do with them.
        if (Schema::hasTable('portal_tasks') && Auth::check()) {
            $isManager = hasPermission('portal_manage');
            $staffId = optional(Auth::user()->staff)->id;

            if ($isManager || $staffId) {
                $tasks = PortalTask::with('assignee')
                    ->whereIn('status', PortalTask::OVERDUE_STATUSES)
                    ->whereMonth('due_date', date('m'))
                    ->whereYear('due_date', date('Y'))
                    ->when(!$isManager, fn ($q) => $q->where('assigned_to', $staffId))
                    ->get();

                foreach ($tasks as $task) {
                    $assigneeName = $task->assignee
                        ? trim($task->assignee->first_name . ' ' . $task->assignee->last_name)
                        : null;

                    $data[] = [
                        'title'    => $task->title . ($isManager && $assigneeName ? " — {$assigneeName}" : ''),
                        'start'    => $task->due_date->format('Y-m-d'),
                        'url'      => route('portal-tasks.show', $task->id),
                        'color'    => $task->is_overdue ? '#FF6A54' : '#936DFF',
                        // The calendar's shared "editable" option lets school
                        // Events be dragged around; a task deadline has
                        // nothing wired up to persist that, so it's turned
                        // off per-event rather than letting it silently
                        // revert on refresh.
                        'editable' => false,
                    ];
                }
            }
        }

        return response()->json($data, 200);
    }

}
