<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\Staff\Staff;
use App\Models\WebsiteSetup\ProgramClass;
use App\Repositories\WebsiteSetup\ProgramClassRepository;
use App\Services\B2Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Resolves a Project/Quiz/Worksheet/Assignment's uploaded file (or its
 *  plain pasted link, as a fallback) - mirrors ProgramClassMaterialController,
 *  just keyed by {id, type} instead of a child row, since these four are
 *  single fields directly on the ProgramClass itself. Download access can
 *  be restricted by role via Lesson Materials -> Download Access - see
 *  lessonMaterialDownloadRoleAllowed(). Also carries the same teacher
 *  upload -> Coordinator (optional) -> Admin review chain
 *  ProgramClassMaterialController has for generic Resources - see
 *  ProgramClass::hasPendingRevision(). */
class ProgramClassFileController extends Controller
{
    private const TYPES = ['project', 'quiz', 'worksheet', 'assignment'];

    public function download(int $id, string $type, B2Storage $storage)
    {
        $user = auth()->user();
        if (!lessonMaterialDownloadRoleAllowed($user ? (int) $user->role_id : null)) {
            abort(403, "Your role doesn't have download access to this file. Ask your administrator.");
        }

        if (!in_array($type, self::TYPES, true)) {
            abort(404);
        }

        $row = ProgramClass::find($id);
        if (!$row) {
            abort(404);
        }

        $storageKey = $row->{"{$type}_storage_key"};
        if ($storageKey) {
            $url = $storage->temporaryDownloadUrl($storageKey);
            if (!$url) {
                abort(503, 'File storage is temporarily unavailable.');
            }
            return redirect()->away($url);
        }

        $linkUrl = $row->{"{$type}_link_url"};
        if ($linkUrl) {
            return redirect()->away($linkUrl);
        }

        abort(404);
    }

    /** Same "admin, or the teacher assigned to this lesson's program" rule
     *  ProgramClassMaterialController uses. */
    private function authorizeClass(ProgramClass $row): void
    {
        $program = $row->program;
        if (!$program) {
            abort(404);
        }
        $user = Auth::user();
        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        if (!$isAdmin) {
            $staffId = $user->staff->id ?? null;
            if (!$staffId || !$program->teachers->contains('id', $staffId)) {
                abort(403, "You're not assigned to teach this program.");
            }
        }
    }

    /** Flips this gradable item's release-to-students switch without
     *  touching approval/grading - mirrors ProgramClassMaterialController::
     *  toggleVisibility(). Called via fetch() so the toggle can save
     *  instantly without a full page reload. */
    public function toggleVisibility(Request $request, int $id, string $type)
    {
        if (!in_array($type, self::TYPES, true)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $row = ProgramClass::with('program.teachers')->find($id);
        if (!$row) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $this->authorizeClass($row);

        $column = "{$type}_visible";
        $row->$column = !$row->$column;
        $row->save();

        return response()->json(['visible' => $row->$column]);
    }

    /** Teacher (or admin) uploads a replacement file/link for this
     *  lesson's Project/Quiz/Worksheet/Assignment - this never touches the
     *  live {$type}_storage_key/{$type}_link_url/{$type}_description, so
     *  the original stays exactly what everyone sees until the replacement
     *  is approved. Mirrors ProgramClassMaterialController::uploadRevision(). */
    public function uploadRevision(Request $request, int $id, string $type, B2Storage $storage)
    {
        if (!in_array($type, self::TYPES, true)) {
            abort(404);
        }

        $row = ProgramClass::with('program.teachers')->find($id);
        if (!$row) {
            return redirect()->back()->with('danger', 'Lesson not found.');
        }
        $this->authorizeClass($row);

        $request->validate([
            'pending_link_url'    => 'nullable|string|max:500',
            'pending_description' => 'nullable|string|max:2000',
            'pending_file'        => 'nullable|file|max:51200',
        ]);

        $linkUrl = trim((string) $request->pending_link_url);
        if (!$request->hasFile('pending_file') && $linkUrl === '') {
            return redirect()->back()->with('danger', 'Add a replacement file or link before submitting it for review.');
        }

        $storageKey = null;
        $originalFilename = null;
        if ($request->hasFile('pending_file')) {
            $uploaded = $storage->upload($request->file('pending_file'), 'program-class-materials');
            if (!$uploaded['ok']) {
                return redirect()->back()->with('danger', $uploaded['message']);
            }
            $storageKey = $uploaded['storage_key'];
            $originalFilename = $uploaded['original_filename'];
        }

        $staffId = Auth::user()->staff?->id;
        $row->{"pending_{$type}_storage_key"}            = $storageKey;
        $row->{"pending_{$type}_original_filename"}      = $originalFilename;
        $row->{"pending_{$type}_link_url"}               = $storageKey ? null : ($linkUrl ?: null);
        $row->{"pending_{$type}_description"}            = trim((string) $request->pending_description) ?: null;
        $row->{"pending_{$type}_status"}                 = ProgramClass::PENDING_SUBMITTED;
        $row->{"pending_{$type}_submitted_by"}           = $staffId;
        $row->{"pending_{$type}_submitted_at"}           = now();
        $row->{"pending_{$type}_coordinator_id"}         = null;
        $row->{"pending_{$type}_coordinator_reviewed_at"} = null;
        $row->save();

        $courseUrl = app(ProgramClassRepository::class)->courseDetailsUrl($row->program);
        $label = ucfirst($type) . ': ' . $row->title;

        if ($staffId) {
            Staff::find($staffId)?->coordinators->each(function ($coordinator) use ($label, $courseUrl) {
                if ($coordinator->user_id) {
                    \App\Services\Portal\PortalNotifier::send($coordinator->user_id, 'Resource update ready for review', $label, $courseUrl);
                }
            });
        }
        \App\Models\User::where('role_id', 1)->get()->each(function ($admin) use ($label, $courseUrl) {
            \App\Services\Portal\PortalNotifier::send($admin->id, 'Resource update ready for review', $label, $courseUrl);
        });

        return redirect()->back()->with('success', 'Submitted for review - the current one stays live until this is approved.');
    }

    /** Coordinator's own decision - never the final approval, only passes
     *  it on to Admin or sends it back. Mirrors ProgramClassMaterialController::
     *  coordinatorDecideRevision(). */
    public function coordinatorDecideRevision(Request $request, int $id, string $type)
    {
        if (!in_array($type, self::TYPES, true)) {
            abort(404);
        }

        $row = ProgramClass::find($id);
        if (!$row || !$row->hasPendingRevision($type)) {
            return redirect()->back()->with('danger', 'There is no pending revision to review.');
        }

        $user = Auth::user();
        $coordinatorStaffId = (int) $user->role_id !== 1 ? ($user->staff->id ?? null) : null;
        if (!$coordinatorStaffId || !hasPermission('class_content_coordinator_review')) {
            abort(403, ___('alert.You are not authorized to access this page'));
        }
        $coordinatorStaff = Staff::find($coordinatorStaffId);
        if (!$coordinatorStaff || !$coordinatorStaff->coordinatees->contains('id', $row->{"pending_{$type}_submitted_by"})) {
            abort(403, "This isn't one of your assigned teachers' submissions.");
        }

        $request->validate(['decision' => 'required|in:send_to_admin,request_changes', 'feedback' => 'nullable|string|max:2000']);

        $courseUrl = app(ProgramClassRepository::class)->courseDetailsUrl($row->program);

        if ($request->decision === 'request_changes') {
            $this->clearPendingRevision($row, $type, 'Changes requested on your resource update', $request->input('feedback'), $courseUrl);
            return redirect()->back()->with('success', 'Sent back to the teacher with your feedback.');
        }

        $row->{"pending_{$type}_status"}                 = ProgramClass::PENDING_COORDINATOR_REVIEWED;
        $row->{"pending_{$type}_coordinator_id"}         = $coordinatorStaffId;
        $row->{"pending_{$type}_coordinator_reviewed_at"} = now();
        $row->save();

        $label = ucfirst($type) . ': ' . $row->title;
        \App\Models\User::where('role_id', 1)->get()->each(function ($admin) use ($label, $courseUrl) {
            \App\Services\Portal\PortalNotifier::send($admin->id, 'Resource update ready for your approval', $label, $courseUrl);
        });

        return redirect()->back()->with('success', 'Passed on to Admin for final approval.');
    }

    /** Admin's (or anyone with class_content_approve's) final decision -
     *  can act at any stage. Approving overwrites the live file/link/
     *  description with the pending one and clears pending_{$type}_* -
     *  there's no lasting "revised" flag, same rule as Resources. Mirrors
     *  ProgramClassMaterialController::adminDecideRevision(). */
    public function adminDecideRevision(Request $request, int $id, string $type)
    {
        if (!in_array($type, self::TYPES, true)) {
            abort(404);
        }
        if (!hasPermission('class_content_approve')) {
            abort(403, ___('alert.You are not authorized to access this page'));
        }

        $row = ProgramClass::find($id);
        if (!$row || !$row->hasPendingRevision($type)) {
            return redirect()->back()->with('danger', 'There is no pending revision to decide on.');
        }

        $request->validate(['decision' => 'required|in:approve,request_changes', 'feedback' => 'nullable|string|max:2000']);

        $courseUrl = app(ProgramClassRepository::class)->courseDetailsUrl($row->program);

        if ($request->decision === 'request_changes') {
            $this->clearPendingRevision($row, $type, 'Changes requested on your resource update', $request->input('feedback'), $courseUrl);
            return redirect()->back()->with('success', 'Sent back to the teacher with your feedback.');
        }

        $uploaderUserId = Staff::find($row->{"pending_{$type}_submitted_by"})?->user_id;

        $row->{"{$type}_storage_key"}       = $row->{"pending_{$type}_storage_key"};
        $row->{"{$type}_original_filename"} = $row->{"pending_{$type}_original_filename"};
        $row->{"{$type}_link_url"}          = $row->{"pending_{$type}_link_url"};
        $row->{"{$type}_description"}       = $row->{"pending_{$type}_description"} ?: $row->{"{$type}_description"};
        $row->{"pending_{$type}_storage_key"} = null;
        $row->{"pending_{$type}_original_filename"} = null;
        $row->{"pending_{$type}_link_url"} = null;
        $row->{"pending_{$type}_description"} = null;
        $row->{"pending_{$type}_status"} = null;
        $row->{"pending_{$type}_submitted_by"} = null;
        $row->{"pending_{$type}_submitted_at"} = null;
        $row->{"pending_{$type}_coordinator_id"} = null;
        $row->{"pending_{$type}_coordinator_reviewed_at"} = null;
        $row->save();

        if ($uploaderUserId) {
            \App\Services\Portal\PortalNotifier::send($uploaderUserId, 'Resource update approved', ucfirst($type) . ': ' . $row->title, $courseUrl);
        }

        return redirect()->back()->with('success', 'Approved - the new version is now live.');
    }

    /** Shared by coordinatorDecideRevision()/adminDecideRevision()'s
     *  "request_changes" branch - drops the pending upload entirely, never
     *  touches the live one either way. */
    private function clearPendingRevision(ProgramClass $row, string $type, string $title, ?string $feedback, string $courseUrl): void
    {
        $uploaderUserId = Staff::find($row->{"pending_{$type}_submitted_by"})?->user_id;

        $row->{"pending_{$type}_storage_key"} = null;
        $row->{"pending_{$type}_original_filename"} = null;
        $row->{"pending_{$type}_link_url"} = null;
        $row->{"pending_{$type}_description"} = null;
        $row->{"pending_{$type}_status"} = null;
        $row->{"pending_{$type}_submitted_by"} = null;
        $row->{"pending_{$type}_submitted_at"} = null;
        $row->{"pending_{$type}_coordinator_id"} = null;
        $row->{"pending_{$type}_coordinator_reviewed_at"} = null;
        $row->save();

        if ($uploaderUserId) {
            \App\Services\Portal\PortalNotifier::send($uploaderUserId, $title, $feedback ?: (ucfirst($type) . ': ' . $row->title), $courseUrl);
        }
    }

    /** Opens the pending (not-yet-approved) file/link directly, like
     *  download() but for the proposed replacement - only Admin, the
     *  Coordinator reviewing it, or the teacher who uploaded it may reach
     *  it; a student never does. */
    public function pendingPreview(int $id, string $type, B2Storage $storage)
    {
        if (!in_array($type, self::TYPES, true)) {
            abort(404);
        }

        $row = ProgramClass::with('program.teachers')->find($id);
        if (!$row || !$row->hasPendingRevision($type)) {
            abort(404);
        }

        $user = Auth::user();
        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        $staffId = $user->staff->id ?? null;
        $isManager = $isAdmin || ($staffId && $row->program && $row->program->teachers->contains('id', $staffId));
        $isUploader = $staffId && $staffId === $row->{"pending_{$type}_submitted_by"};
        $isCoordinator = $staffId && hasPermission('class_content_coordinator_review')
            && Staff::find($staffId)?->coordinatees->contains('id', $row->{"pending_{$type}_submitted_by"});

        if (!$isManager && !$isUploader && !$isCoordinator) {
            abort(403, "You're not authorized to view this pending update.");
        }

        $storageKey = $row->{"pending_{$type}_storage_key"};
        if ($storageKey) {
            $url = $storage->temporaryDownloadUrl($storageKey);
            if (!$url) {
                abort(503, 'File storage is temporarily unavailable.');
            }
            return redirect()->away($url);
        }

        $linkUrl = $row->{"pending_{$type}_link_url"};
        if ($linkUrl) {
            return redirect()->away($linkUrl);
        }

        abort(404);
    }
}
