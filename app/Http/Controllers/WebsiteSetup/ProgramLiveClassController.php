<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramLiveClass;
use App\Services\Portal\PortalNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A teacher assigned to a Program (same rule ProgramUnitController uses)
 *  or an admin schedules a live class meeting link + date/time against that
 *  whole Program. The moment it's created, every student in
 *  Program::students() - the same enrolment roster Progress & Report reads -
 *  gets a SystemNotification via PortalNotifier, so only students actually
 *  enrolled in that course are told. Shown on Course Details
 *  (class-content._live-classes-block) and read from the student dashboard
 *  (StudentPanel\DashboardRepository). */
class ProgramLiveClassController extends Controller
{
    private function authorizeProgram(Program $program): void
    {
        $user = Auth::user();
        if ($user && (int) $user->role_id !== 1) {
            $staffId = $user->staff->id ?? null;
            if (!$staffId || !$program->teachers()->where('staff.id', $staffId)->exists()) {
                abort(403, "You're not assigned to teach this program.");
            }
        }
    }

    public function store(Request $request, $programId)
    {
        $program = Program::with('students')->find($programId);
        if (!$program) {
            return redirect()->back()->with('danger', ___('alert.not_found'));
        }
        $this->authorizeProgram($program);

        $request->validate([
            'title'        => 'nullable|string|max:150',
            'meeting_link' => 'required|url|max:500',
            'class_date'   => 'required|date',
            'class_time'   => 'required',
        ]);

        $startsAt = \Carbon\Carbon::parse($request->class_date . ' ' . $request->class_time);
        $user     = Auth::user();
        $staffId  = ((int) ($user->role_id ?? 0) !== 1) ? ($user->staff->id ?? null) : null;

        $liveClass = ProgramLiveClass::create([
            'program_id'          => $program->id,
            'title'               => $request->title ?: null,
            'meeting_link'        => $request->meeting_link,
            'starts_at'           => $startsAt,
            'created_by_staff_id' => $staffId,
        ]);

        $notifyTitle   = 'New live class: ' . $program->title;
        $notifyMessage = ($liveClass->title ?: 'Live class') . ' on ' . $startsAt->format('D, d M Y \a\t g:i A') . '. Tap to join when it starts.';
        foreach ($program->students as $student) {
            PortalNotifier::send($student->user_id, $notifyTitle, $notifyMessage, $liveClass->meeting_link);
        }

        return redirect()->back()->with('success', 'Live class scheduled - ' . $program->students->count() . ' enrolled student(s) notified.');
    }

    public function destroy($id)
    {
        $liveClass = ProgramLiveClass::with('program')->find($id);
        if (!$liveClass) {
            return response()->json([___('alert.not_found'), 'error', ___('alert.oops'), ___('alert.OK')]);
        }
        $this->authorizeProgram($liveClass->program);

        $liveClass->delete();

        return response()->json(['Live class removed.', 'success', ___('alert.deleted'), ___('alert.OK')]);
    }
}
