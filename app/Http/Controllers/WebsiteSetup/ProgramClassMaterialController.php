<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\ProgramClass;
use App\Models\WebsiteSetup\ProgramClassMaterial;
use App\Services\B2Storage;
use App\Services\FilePreviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProgramClassMaterialController extends Controller
{
    /** Same "admin, or the teacher assigned to this lesson's program" rule
     *  used throughout Program Class. */
    private function authorizeLesson(ProgramClass $class): void
    {
        $user = Auth::user();
        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        if (!$isAdmin) {
            $staffId = $user->staff->id ?? null;
            if (!$staffId || !$class->program->teachers->contains('id', $staffId)) {
                abort(403, "You're not assigned to teach this program.");
            }
        }
    }

    /** The signed-URL middleware is still the base access control (this
     *  route sits outside AdminPanel, same as ClassContentMaterialController),
     *  but download access can additionally be restricted by role via
     *  Lesson Materials -> Download Access - see
     *  lessonMaterialDownloadRoleAllowed(). */
    public function download($material, B2Storage $storage)
    {
        $user = auth()->user();
        if (!lessonMaterialDownloadRoleAllowed($user ? (int) $user->role_id : null)) {
            abort(403, "Your role doesn't have download access to this file. Ask your administrator.");
        }

        $row = ProgramClassMaterial::find($material);
        if (!$row) {
            abort(404);
        }

        if ($row->storage_key) {
            $url = $storage->temporaryDownloadUrl($row->storage_key);
            if (!$url) {
                abort(503, 'File storage is temporarily unavailable.');
            }
            return redirect()->away($url);
        }

        if ($row->url) {
            return redirect()->away($row->url);
        }

        abort(404);
    }

    /** Called via fetch() from Course Details' "Preview" button - returns
     *  what to embed rather than redirecting, since the caller is already
     *  on an authenticated admin page (no signed-URL dance needed here). */
    public function previewUrl($material, B2Storage $storage, FilePreviewService $preview)
    {
        $user = auth()->user();
        if (!lessonMaterialDownloadRoleAllowed($user ? (int) $user->role_id : null)) {
            return response()->json(['type' => 'denied']);
        }

        $row = ProgramClassMaterial::find($material);
        if (!$row) {
            return response()->json(['type' => 'none']);
        }

        $fileUrl = $row->storage_key ? $storage->temporaryDownloadUrl($row->storage_key, 1800) : $row->url;

        return response()->json($preview->resolve($fileUrl, $row->original_filename ?: $row->label, $row->description));
    }

    /** Lets whoever can manage this lesson (its teacher, or an admin) add
     *  one Resource straight from Course Details, without opening the full
     *  lesson Edit screen - a label plus a file, a pasted link, a note of
     *  instructions, or any mix of those (a resource can be pure
     *  instructions with no file/link at all). Same upload path bulk
     *  import and the Edit form's own materials repeater already use. */
    public function quickAdd(Request $request, $programClass, B2Storage $storage)
    {
        $class = ProgramClass::with('program.teachers')->find($programClass);
        if (!$class) {
            return redirect()->back()->with('danger', 'Lesson not found.');
        }
        $this->authorizeLesson($class);

        $request->validate([
            'label'       => 'required|string|max:150',
            'url'         => 'nullable|string|max:500',
            'description' => 'nullable|string|max:2000',
            'file'        => 'nullable|file|max:51200',
        ]);

        if (!$request->hasFile('file') && trim((string) $request->url) === '' && trim((string) $request->description) === '') {
            return redirect()->back()->with('danger', 'Add a file, a link, or some instructions for that resource.');
        }

        $storageKey = null;
        $originalFilename = null;
        if ($request->hasFile('file')) {
            $uploaded = $storage->upload($request->file('file'), 'program-class-materials');
            if (!$uploaded['ok']) {
                return redirect()->back()->with('danger', $uploaded['message']);
            }
            $storageKey = $uploaded['storage_key'];
            $originalFilename = $uploaded['original_filename'];
        }

        ProgramClassMaterial::create([
            'program_class_id'  => $class->id,
            'label'             => $request->label,
            'description'       => trim((string) $request->description) ?: null,
            'url'               => $storageKey ? null : (trim((string) $request->url) ?: null),
            'storage_key'       => $storageKey,
            'original_filename' => $originalFilename,
            'sort_order'        => $class->materials()->count(),
        ]);

        return redirect()->back()->with('success', 'Resource added.');
    }

    /** Lets whoever can manage this lesson remove one Resource - from
     *  Course Details' Resources list or the Units & Modules page's own
     *  per-lesson Resources panel. Only removes the database row; the
     *  uploaded file itself stays in storage (B2Storage has no delete of
     *  its own, same as every other delete in this app). */
    public function destroy($material)
    {
        $row = ProgramClassMaterial::with('programClass.program.teachers')->find($material);
        if (!$row) {
            return redirect()->back()->with('danger', 'That resource was already removed.');
        }
        $this->authorizeLesson($row->programClass);

        $row->delete();

        return redirect()->back()->with('success', 'Resource removed.');
    }

    /** Hides/shows one Resource to students without deleting it - see
     *  ProgramClassMaterial::is_visible. Called via fetch() so the toggle
     *  switch can flip instantly without a full page reload. */
    public function toggleVisibility($material)
    {
        $row = ProgramClassMaterial::with('programClass.program.teachers')->find($material);
        if (!$row) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $this->authorizeLesson($row->programClass);

        $row->is_visible = !$row->is_visible;
        $row->save();

        return response()->json(['is_visible' => $row->is_visible]);
    }

    /** Sets this Resource's own display position among its lesson's other
     *  Resources - the "pick the number" alternative to drag-and-drop.
     *  Called via fetch() from the number field next to it. */
    public function updateOrder(Request $request, $material)
    {
        $row = ProgramClassMaterial::with('programClass.program.teachers')->find($material);
        if (!$row) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $this->authorizeLesson($row->programClass);

        $request->validate(['sort_order' => 'required|integer|min:0']);
        $row->sort_order = (int) $request->sort_order;
        $row->save();

        return response()->json(['message' => 'Order updated.']);
    }
}
