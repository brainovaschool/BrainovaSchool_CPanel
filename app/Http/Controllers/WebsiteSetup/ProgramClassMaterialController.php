<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramClass;
use App\Models\WebsiteSetup\ProgramClassMaterial;
use App\Models\WebsiteSetup\ProgramModule;
use App\Models\WebsiteSetup\ProgramUnit;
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
        $this->authorizeProgramAccess($class->program);
    }

    /** A Resource's owner can be a Lesson, a Module, or a Unit (see
     *  ProgramClassMaterial::resolveProgram()) - this is the one check
     *  every mutating action on a Resource goes through regardless of
     *  which. */
    private function authorizeMaterial(ProgramClassMaterial $row): void
    {
        $program = $row->resolveProgram();
        if (!$program) {
            abort(404);
        }
        $this->authorizeProgramAccess($program);
    }

    /** Shared by authorizeLesson()/authorizeMaterial() and
     *  bulkSetVisibility()'s module scope (a module's unit's program). */
    private function authorizeProgramAccess(Program $program): void
    {
        $user = Auth::user();
        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        if (!$isAdmin) {
            $staffId = $user->staff->id ?? null;
            if (!$staffId || !$program->teachers->contains('id', $staffId)) {
                abort(403, "You're not assigned to teach this program.");
            }
        }
    }

    /** Shared quick-add body for quickAdd()/quickAddToModule()/
     *  quickAddToUnit() - only what owner column gets set differs. */
    private function storeQuickAdd(Request $request, B2Storage $storage, array $ownerColumn, $owner)
    {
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

        ProgramClassMaterial::create(array_merge($ownerColumn, [
            'label'             => $request->label,
            'description'       => trim((string) $request->description) ?: null,
            'url'               => $storageKey ? null : (trim((string) $request->url) ?: null),
            'storage_key'       => $storageKey,
            'original_filename' => $originalFilename,
            'sort_order'        => $owner->materials()->count(),
        ]));

        return redirect()->back()->with('success', 'Resource added.');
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

        $row = ProgramClassMaterial::with(['programClass.program.teachers', 'module.unit.program.teachers', 'unit.program.teachers'])->find($material);
        if (!$row) {
            abort(404);
        }

        $isAdmin = (int) ($user->role_id ?? 0) === 1;
        $staffId = $user->staff->id ?? null;
        // Whoever actually manages this (admin, or the assigned teacher of
        // whichever program it ultimately belongs to, from Units &
        // Modules) can always download it to edit and re-upload it -
        // visibility/allow_download are controls for everyone ELSE
        // (students, and staff only viewing read-only Course Details), not
        // for the person maintaining the content.
        $resolvedProgram = $row->resolveProgram();
        $isManager = $isAdmin || ($staffId && $resolvedProgram && $resolvedProgram->teachers->contains('id', $staffId));

        // This route is shared by both the admin/teacher Course Details page
        // and the student portal's own (see ProgramClassMaterial::
        // downloadUrl()), so "visible" means something different depending
        // on who's asking: a student only ever needs is_visible (visible to
        // students); staff who aren't admin need visible_to_staff instead.
        if (!$isManager) {
            $allowed = $user->student ? $row->is_visible : $row->visible_to_staff;
            if (!$allowed) {
                abort(403, "This resource isn't visible to your role.");
            }
            // Separate from visibility - a resource can still be
            // previewable while its Download link is switched off (e.g.
            // Classwork answers), checked here too since the signed URL
            // this generates is otherwise retrievable on its own.
            if (!$row->allow_download) {
                abort(403, 'Downloads are turned off for this resource.');
            }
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
        // This route is only ever called from the admin/teacher Course
        // Details page (students use their own, enrollment-checked route -
        // see CourseCategoryRepository::materialPreviewData()), so the only
        // audience to check here is staff.
        if ((int) ($user->role_id ?? 0) !== 1 && !$row->visible_to_staff) {
            return response()->json(['type' => 'denied']);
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

        return $this->storeQuickAdd($request, $storage, ['program_class_id' => $class->id], $class);
    }

    /** Same as quickAdd(), but the Resource belongs to this whole Module
     *  (e.g. "Module 1.4 test") rather than to one of its Lessons - see
     *  ProgramClassMaterial::resolveProgram(). */
    public function quickAddToModule(Request $request, $module, B2Storage $storage)
    {
        $module = ProgramModule::with('unit.program.teachers')->find($module);
        if (!$module) {
            return redirect()->back()->with('danger', 'Module not found.');
        }
        $this->authorizeProgramAccess($module->unit->program);

        return $this->storeQuickAdd($request, $storage, ['program_module_id' => $module->id], $module);
    }

    /** Same as quickAdd(), but the Resource belongs to this whole Unit
     *  (e.g. "Unit 1 test", "Final assessment") rather than to one of its
     *  Lessons or Modules - see ProgramClassMaterial::resolveProgram(). */
    public function quickAddToUnit(Request $request, $unit, B2Storage $storage)
    {
        $unit = ProgramUnit::with('program.teachers')->find($unit);
        if (!$unit) {
            return redirect()->back()->with('danger', 'Unit not found.');
        }
        $this->authorizeProgramAccess($unit->program);

        return $this->storeQuickAdd($request, $storage, ['program_unit_id' => $unit->id], $unit);
    }

    /** Lets whoever can manage this lesson remove one Resource - from
     *  Course Details' Resources list or the Units & Modules page's own
     *  per-lesson Resources panel. Only removes the database row; the
     *  uploaded file itself stays in storage (B2Storage has no delete of
     *  its own, same as every other delete in this app). */
    public function destroy($material)
    {
        $row = ProgramClassMaterial::with(['programClass.program.teachers', 'module.unit.program.teachers', 'unit.program.teachers'])->find($material);
        if (!$row) {
            return redirect()->back()->with('danger', 'That resource was already removed.');
        }
        $this->authorizeMaterial($row);

        $row->delete();

        return redirect()->back()->with('success', 'Resource removed.');
    }

    /** Maps the 3 independent switches a Resource has to their column:
     *  'students' (is_visible), 'staff' (visible_to_staff - teacher &
     *  coordinator), or 'download' (allow_download - the Download link/
     *  button, independent of whether it's visible/previewable at all). */
    private function visibilityColumn(?string $field): string
    {
        return match ($field) {
            'staff'    => 'visible_to_staff',
            'download' => 'allow_download',
            default    => 'is_visible',
        };
    }

    /** Flips one of a Resource's 3 switches without deleting it - see
     *  visibilityColumn(). Called via fetch() so the checkbox can save
     *  instantly without a full page reload. */
    public function toggleVisibility(Request $request, $material)
    {
        $row = ProgramClassMaterial::with(['programClass.program.teachers', 'module.unit.program.teachers', 'unit.program.teachers'])->find($material);
        if (!$row) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $this->authorizeMaterial($row);

        $column = $this->visibilityColumn($request->input('field'));
        $row->$column = !$row->$column;
        $row->save();

        return response()->json([
            'is_visible'       => $row->is_visible,
            'visible_to_staff' => $row->visible_to_staff,
            'allow_download'   => $row->allow_download,
        ]);
    }

    /** Sets one of those 3 switches for every Resource under either a
     *  whole lesson or a whole Module at once - the alternative to
     *  toggling each Resource one by one, which gets tedious once a
     *  lesson has 5-6 of them. Called via fetch() from the "Show/Hide/
     *  Allow/Block all ..." buttons on the Units & Modules page. */
    public function bulkSetVisibility(Request $request)
    {
        $request->validate([
            'scope' => 'required|in:lesson,module',
            'id'    => 'required|integer',
            'field' => 'required|in:students,staff,download',
            'value' => 'required|boolean',
        ]);

        $column = $this->visibilityColumn($request->field);

        if ($request->scope === 'lesson') {
            $lesson = ProgramClass::with('program.teachers')->find($request->id);
            if (!$lesson) {
                return response()->json(['message' => 'Lesson not found.'], 404);
            }
            $this->authorizeLesson($lesson);
            $classIds = [$lesson->id];
        } else {
            $module = \App\Models\WebsiteSetup\ProgramModule::with('unit.program.teachers', 'lessons')->find($request->id);
            if (!$module) {
                return response()->json(['message' => 'Module not found.'], 404);
            }
            $this->authorizeProgramAccess($module->unit->program);
            $classIds = $module->lessons->pluck('id')->all();
        }

        $count = ProgramClassMaterial::whereIn('program_class_id', $classIds)->update([$column => (bool) $request->value]);

        return response()->json(['message' => $count . ' resource(s) updated.', 'updated' => $count]);
    }

    /** Sets this Resource's own display position among its lesson's other
     *  Resources - the "pick the number" alternative to drag-and-drop.
     *  Called via fetch() from the number field next to it. */
    public function updateOrder(Request $request, $material)
    {
        $row = ProgramClassMaterial::with(['programClass.program.teachers', 'module.unit.program.teachers', 'unit.program.teachers'])->find($material);
        if (!$row) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        $this->authorizeMaterial($row);

        $request->validate(['sort_order' => 'required|integer|min:0']);
        $row->sort_order = (int) $request->sort_order;
        $row->save();

        return response()->json(['message' => 'Order updated.']);
    }
}
