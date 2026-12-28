<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\AssessmentSystemController;
use App\Http\Controllers\Controller;
use App\Mail\AssessmentInviteMail;
use App\Mail\AssessmentResultMail;
use App\Models\WebsiteSetup\AssessmentLead;
use App\Models\WebsiteSetup\AssessmentSlot;
use App\Services\AssessmentSheetClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Public "book an assessment" page: a visitor who is NOT a registered
 * Student/User books a slot, and - with no admin ever touching a
 * keyboard - gets a signed link straight into the standalone Assessment
 * System, already auto-assigned to a matching published assessment by
 * grade. See AssessmentSheetClient for the Sheet read/write side and
 * AssessmentSystemController::buildAssessmentLink() for the signed-link
 * side (same scheme the LMS itself uses for a logged-in user, just with
 * a LEAD-{id} pseudo id instead of a real Laravel user).
 */
class AssessmentBookingController extends Controller
{
    // Only subjects that actually have Simple-CSV content built out across
    // grades 1-10 right now. Add a subject here the moment it's ready - this
    // one constant drives the form's checklist AND the server-side
    // validation, so the two can never drift apart again. Must match the
    // Sheet's own `subject` column text exactly (case-sensitive) - this is
    // compared against live Sheet data in subjectsByGrade()/
    // subjectAvailableForGrade(), never just against itself.
    const SUBJECTS = ['Mathematics', 'English', 'Science', 'Urdu', 'Social Studies', 'Islamic Studies'];
    const SYLLABI = ['SNC', 'Matric (SSC)', 'Intermediate (HSSC)', 'Cambridge', 'Pearson Edexcel', 'Oxford', 'Other'];

    public function show()
    {
        $slots = AssessmentSlot::query()->active()
            ->whereDate('slot_date', '>=', now()->toDateString())
            ->orderBy('slot_date')->orderBy('start_time')
            ->get()
            ->filter(fn ($s) => $s->remaining > 0);

        $data['slotsByDate'] = $slots->groupBy(fn ($s) => $s->slot_date->format('Y-m-d'))
            ->map(fn ($group) => $group->map(fn ($s) => [
                'id' => $s->id,
                'label' => $s->time_label,
                'remaining' => $s->remaining,
            ])->values())
            ->toArray();

        $assessments = $this->publishedAssessments();
        $data['availableDates'] = array_keys($data['slotsByDate']);
        $data['eligibleGrades'] = $this->eligibleGrades($assessments);
        $data['subjects'] = self::SUBJECTS;
        $data['subjectsByGrade'] = $this->subjectsByGrade($assessments);

        return view('frontend.book-assessment', compact('data'));
    }

    public function store(Request $request)
    {
        if ($this->isHoneypotTripped($request)) {
            return redirect()->route('frontend.book-assessment')
                ->with('message', 'Thanks! We\'ve received your booking — check your email for the assessment link.');
        }

        $assessments = $this->publishedAssessments();
        $request->validate($this->validationRules($this->eligibleGrades($assessments), $this->subjectsByGrade($assessments)) + [
            'assessment_slot_id'  => 'required|integer|exists:assessment_slots,id',
        ]);

        $slot = AssessmentSlot::find($request->assessment_slot_id);
        if (! $slot || $slot->remaining <= 0 || $slot->status != 1) {
            return back()->withInput()->with('error', 'Sorry — that time just filled up. Please pick another.');
        }
        $slot->increment('booked_count');

        $this->createLeadAndSend($request, $slot);

        return redirect()->route('frontend.book-assessment')
            ->with('message', 'Thanks! We\'ve received your booking — check your email for the assessment link.');
    }

    /**
     * Simple registration - no slot/calendar at all. The assessment is
     * taken whenever the parent opens the emailed link, not at a
     * scheduled time - slot-booking belongs to a LATER step (booking a
     * meeting with the teacher once a result exists), not this one.
     */
    public function registerShow()
    {
        $assessments = $this->publishedAssessments();
        $data['eligibleGrades'] = $this->eligibleGrades($assessments);
        $data['subjects'] = self::SUBJECTS;
        $data['subjectsByGrade'] = $this->subjectsByGrade($assessments);

        return view('frontend.assessment-register', compact('data'));
    }

    public function registerStore(Request $request)
    {
        if ($this->isHoneypotTripped($request)) {
            return redirect()->route('frontend.register-assessment')
                ->with('message', 'Thanks! Check your email for the assessment link.');
        }

        $assessments = $this->publishedAssessments();
        $request->validate($this->validationRules($this->eligibleGrades($assessments), $this->subjectsByGrade($assessments)));

        $this->createLeadAndSend($request, null);

        return redirect()->route('frontend.register-assessment')
            ->with('message', 'Thanks! Check your email for the assessment link.');
    }

    /**
     * Same-origin ping the Assessment System's own JS fires the instant
     * ANY attempt is submitted (see views_run.js's submitRun()) - for a
     * real LMS student this is a pure no-op (no matching lead row), so
     * the Assessment System itself never needs to know or care what a
     * "lead" even is. For a lead, sends the limited (wrong-count only)
     * result email with the teacher-meeting booking link - fully
     * automatic, no teacher review, since a bare count carries no
     * judgment call to get wrong.
     *
     * A lead can be assigned more than one subject (see createLeadAndSend()
     * below), and this fires once per subject submitted, not once per
     * lead - sending the result email after only the FIRST one used to
     * leave every other subject stuck with no way back to the student
     * view that could still open them (the result email signs the
     * parent in read-only). completed_attempt_ids tallies every attempt
     * actually submitted so far, and the email only ever goes out once
     * that tally reaches how many subjects were assigned at booking time
     * (assigned_assessment_id's own comma-separated count) - idempotent
     * either way, since a retried/duplicate ping for an attempt id
     * already tallied changes nothing.
     */
    public function completed(Request $request)
    {
        $uid = (string) $request->query('uid', '');

        if (! str_starts_with($uid, 'LEAD-')) {
            return response()->json(['ok' => true]);
        }

        $lead = AssessmentLead::find((int) substr($uid, 5));
        if (! $lead || $lead->assessment_system_student_id !== $uid) {
            return response()->json(['ok' => true]);
        }

        if (in_array($lead->status, [AssessmentLead::STATUS_REPORTED, AssessmentLead::STATUS_BOOKED_MEETING, AssessmentLead::STATUS_ENROLLED], true)) {
            return response()->json(['ok' => true]); // already reported - never send twice
        }

        $attemptId = (string) $request->query('attemptId', '');
        $done = $lead->completed_attempt_ids ?: [];
        if ($attemptId !== '' && ! in_array($attemptId, $done, true)) {
            $done[] = $attemptId;
        }
        $lead->completed_attempt_ids = $done;
        $lead->status = AssessmentLead::STATUS_TESTED;
        $lead->save();

        $assignedCount = $lead->assigned_assessment_id
            ? count(array_filter(array_map('trim', explode(',', $lead->assigned_assessment_id))))
            : 1;

        if (count($done) < $assignedCount) {
            return response()->json(['ok' => true]); // other assigned subjects still pending - not yet
        }

        // Marks every tallied attempt released on the Sheet - the same
        // flag a teacher's own "Release results" toggle sets - so the
        // parent portal link below actually opens straight to every
        // report instead of "waiting for the teacher to release," with
        // no teacher action needed for this limited view specifically.
        foreach ($done as $doneAttemptId) {
            try {
                (new AssessmentSheetClient())->releaseAttempt($doneAttemptId);
            } catch (\Throwable $e) {
                Log::warning('Assessment attempt release failed: '.$e->getMessage());
            }
        }

        // The email itself carries no score data at all - just a link
        // into a parent-only portal view, where reportBody() (see
        // views_b.js) shows nothing beyond Performance summary and
        // Difficulty-wise performance/Question path for a lead's
        // parent, regardless of this school's normal parent sharing
        // settings (those are for real enrolled students only). A
        // longer expiry than the student's own 7-day link, since a
        // parent may not open this right away and may want to revisit
        // it again before the booked meeting.
        $portalClaims = [
            'uid' => 'LEADP-'.$lead->id,
            'role' => 'parent',
            'name' => $lead->guardian_name,
            'children' => [$uid],
            'exp' => now()->addDays(14)->timestamp,
        ];
        $portalLink = AssessmentSystemController::buildAssessmentLink($portalClaims, $request);

        // Signed, not a login: carries the lead's identity so the
        // teacher-meeting step never re-asks the details already on
        // file - see MeetingBookingController. Also tacked onto the
        // portal link itself (as 'bk') so the in-app "Book a meeting"
        // button on the restricted report (views_b.js) can use the
        // same correct, lead-specific link instead of the old generic
        // registration form.
        $bookingLink = URL::signedRoute('frontend.book-meeting', ['lead' => $lead->id], now()->addDays(30));
        if ($portalLink) {
            $portalLink .= '&bk='.urlencode($bookingLink);
        }

        try {
            Mail::to($lead->email)->send(new AssessmentResultMail([
                'guardian_name' => $lead->guardian_name,
                'student_name' => $lead->student_name,
                'portal_link' => $portalLink,
                'booking_link' => $bookingLink,
            ]));
            $lead->status = AssessmentLead::STATUS_REPORTED;
            $lead->save();
        } catch (\Throwable $e) {
            Log::warning('Assessment result email failed: '.$e->getMessage());
            // stays at STATUS_TESTED - visible on the leads list as "needs attention"
        }

        return response()->json(['ok' => true]);
    }

    private function isHoneypotTripped(Request $request): bool
    {
        // H10: honeypot — a real visitor never sees or fills this field, only a bot would.
        // Caller still treats this as a normal success so the bot doesn't learn to try
        // elsewhere, it just never actually saves/sends anything.
        return trim((string) $request->input('website')) !== '';
    }

    /**
     * Only grades with at least one published, leadIntake-flagged
     * assessment - this is what the registration form's own Grade
     * dropdown is built from too, so a visitor can never even select a
     * grade nothing has been prepared for. Subjects use the fixed list
     * in the class constant - kept to only the ones with real content
     * so a visitor can't pick a subject nothing was built for; a
     * grade/subject pair that still has no matching assessment degrades
     * gracefully in createLeadAndSend() below.
     */
    private function publishedAssessments(): array
    {
        try {
            return (new AssessmentSheetClient())->fetchPublishedAssessments();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function eligibleGrades(array $assessments): array
    {
        $grades = [];
        foreach ($assessments as $a) {
            foreach (($a['grades'] ?? []) as $g) {
                $grades[(int) $g] = true;
            }
        }
        $grades = array_keys($grades);
        sort($grades);

        return $grades;
    }

    /**
     * Grade => the subjects actually covered there, e.g. Science only
     * having content from Grade 4 up. Drives both the form's checklist
     * (disabling a subject the moment an ineligible grade is picked) and
     * subjectAvailableForGrade() below - built from the same live
     * fetchPublishedAssessments() call as eligibleGrades(), so a subject
     * added for a new grade shows up on the form automatically, with no
     * code change needed here.
     */
    private function subjectsByGrade(array $assessments): array
    {
        $map = [];
        foreach ($assessments as $a) {
            $subjects = array_values(array_unique(array_filter(array_map(
                fn ($t) => $t['subject'] ?? null, $a['topics'] ?? []
            ))));
            if (! $subjects) {
                continue;
            }
            foreach (($a['grades'] ?? []) as $g) {
                $g = (int) $g;
                $map[$g] = array_values(array_unique(array_merge($map[$g] ?? [], $subjects)));
            }
        }

        return $map;
    }

    /**
     * Used server-side so a grade/subject combo the form never even
     * offered (see subjectsByGrade()) can't be forced through anyway -
     * e.g. Science for Grade 3. $subjectsByGrade empty (the Sheet fetch
     * failed, or nothing published yet) means "unknown", not "nothing
     * allowed" - eligibleGrades() already blocks the whole submission in
     * that case, so this never needs to double-block it.
     */
    private function subjectAvailableForGrade(string $subject, int $grade, array $subjectsByGrade): bool
    {
        return ! $subjectsByGrade || in_array($subject, $subjectsByGrade[$grade] ?? [], true);
    }

    private function validationRules(array $eligibleGrades = [], array $subjectsByGrade = []): array
    {
        return [
            'guardian_name'       => 'required|string|max:120',
            'student_name'        => 'required|string|max:120',
            'student_age'         => 'nullable|string|max:40',
            'grade'               => $eligibleGrades ? ['required', 'integer', Rule::in($eligibleGrades)] : 'required|integer|between:1,10',
            'syllabus'            => ['required', 'string', Rule::in(self::SYLLABI)],
            // A checklist, not a dropdown - a parent wanting more than one
            // subject assessed picks them all in one visit instead of
            // filling the whole form again per subject. Still saved into
            // the single `subject` column, as a comma-joined list - see
            // createLeadAndSend(), which now also matches on subject,
            // not grade alone.
            'subjects'            => 'required|array|min:1',
            // The form's own JS already disables a subject the picked
            // grade doesn't cover (e.g. Science below Grade 4) - this is
            // the same check made server-side, so disabling it client-side
            // is a convenience, not the only thing stopping it.
            'subjects.*'          => [
                Rule::in(self::SUBJECTS),
                function ($attribute, $value, $fail) use ($subjectsByGrade) {
                    $grade = (int) request('grade');
                    if (! $this->subjectAvailableForGrade($value, $grade, $subjectsByGrade)) {
                        $fail($value.' isn\'t available for Grade '.$grade.' yet.');
                    }
                },
            ],
            'email'               => 'required|email|max:150',
            'whatsapp_number'     => 'required|string|max:40',
            'city'                => 'nullable|string|max:100',
            'message'             => 'nullable|string|max:2000',
            'consent'             => 'required|accepted',
        ];
    }

    /**
     * Shared by both entry points: creates the lead row, auto-assigns a
     * published assessment by grade (see AssessmentSheetClient), builds
     * the signed anonymous link, and emails it - a mail/Sheet failure
     * never blocks the visitor's own confirmation, only gets logged.
     */
    private function createLeadAndSend(Request $request, ?AssessmentSlot $slot): AssessmentLead
    {
        $lead = new AssessmentLead();
        $lead->guardian_name = $request->guardian_name;
        $lead->student_name = $request->student_name;
        $lead->student_age = $request->student_age;
        $lead->grade = (int) $request->grade;
        $lead->syllabus = $request->syllabus;
        $lead->subject = implode(', ', (array) $request->input('subjects', []));
        $lead->email = $request->email;
        $lead->whatsapp_number = $request->whatsapp_number;
        $lead->city = $request->city;
        $lead->message = $request->message;
        $lead->assessment_slot_id = $slot?->id;
        $lead->status = AssessmentLead::STATUS_NEW;
        $lead->save();

        $lead->assessment_system_student_id = 'LEAD-'.$lead->id;

        // Auto-assign to a published, leadIntake-flagged assessment
        // (see AssessmentSheetClient::fetchPublishedAssessments()) for
        // EACH requested subject, not just one overall - the form's
        // Subject(s) field is a checklist, so a parent who ticked both
        // Science and Maths should be assigned both, not whichever one
        // happened to match first. Per subject: prefer a match that also
        // covers the requested syllabus (unless the assessment left
        // syllabus blank, meaning "any"); fall back to a subject-only
        // match otherwise. If NONE of the requested subjects matched
        // anything at all, fall back to one grade-only match so the lead
        // still gets something rather than nothing. None found at all is
        // never a hard failure: the lead still gets created and emailed,
        // just without an assigned assessment yet - visible to admin as
        // needing attention on the leads list.
        try {
            $sheet = new AssessmentSheetClient();
            $assessments = $sheet->fetchPublishedAssessments();
            $requestedSubjects = (array) $request->input('subjects', []);
            $gradeMatches = collect($assessments)->filter(function ($a) use ($lead) {
                $grades = array_map('intval', $a['grades'] ?? []);
                return in_array($lead->grade, $grades, true);
            });
            // An assessment's own syllabus list is empty by default,
            // meaning "any syllabus" - same "leave empty to ignore"
            // convention the Builder already uses for grades, so an
            // older/untagged assessment still matches exactly as before.
            $bySyllabus = fn ($a) => empty($a['syllabus']) || in_array($lead->syllabus, (array) $a['syllabus'], true);

            $matches = collect();
            foreach ($requestedSubjects as $subject) {
                $bySubject = function ($a) use ($subject) {
                    $subjects = collect($a['topics'] ?? [])->pluck('subject')->unique();
                    return $subjects->contains($subject);
                };
                $m = $gradeMatches->first(fn ($a) => $bySubject($a) && $bySyllabus($a))
                    ?? $gradeMatches->first($bySubject);
                if ($m) {
                    $matches->push($m);
                }
            }
            $matches = $matches->unique('id')->values();
            if ($matches->isEmpty() && $gradeMatches->isNotEmpty()) {
                $matches = collect([$gradeMatches->first()]);
            }

            if ($sheet->assignLead($lead->assessment_system_student_id, $lead->student_name, $lead->grade, $matches->all())) {
                if ($matches->isNotEmpty()) {
                    $lead->assigned_assessment_id = $matches->pluck('id')->implode(', ');
                    $lead->assigned_assessment_title = $matches->pluck('title')->implode(', ');
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Assessment auto-assignment failed: '.$e->getMessage());
        }

        $claims = [
            'uid' => $lead->assessment_system_student_id,
            'role' => 'student',
            'name' => $lead->student_name,
            'exp' => now()->addDays(7)->timestamp,
        ];
        $link = AssessmentSystemController::buildAssessmentLink($claims, $request);
        $lead->assessment_link = $link;

        if ($link) {
            try {
                Mail::to($lead->email)->send(new AssessmentInviteMail([
                    'guardian_name' => $lead->guardian_name,
                    'student_name' => $lead->student_name,
                    'slot_label' => $slot
                        ? $slot->slot_date->format('D, d M Y').' · '.$slot->time_label
                        : 'Whenever you\'re ready',
                    'subject' => $lead->subject,
                    'grade' => 'Grade '.$lead->grade,
                    'assessment_link' => $link,
                ]));
                $lead->link_sent_at = now();
                $lead->status = AssessmentLead::STATUS_INVITED;
            } catch (\Throwable $e) {
                Log::warning('Assessment invite email failed: '.$e->getMessage());
            }
        }

        $lead->save();

        return $lead;
    }
}
