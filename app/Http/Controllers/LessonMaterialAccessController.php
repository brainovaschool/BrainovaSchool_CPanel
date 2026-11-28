<?php

namespace App\Http\Controllers;

use App\Enums\RoleEnum;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Http\Request;

/** Admin-only checklist of which roles may download a lesson's materials
 *  and files - covers both the Program Class system (Academics Boost etc.)
 *  and the older Class Content system, since from an admin's point of
 *  view "lesson materials" is one thing regardless of which of those
 *  built it. Mirrors AssessmentSystemController's own Staff Access page -
 *  same Setting-backed checklist pattern, just for a different setting
 *  key. See lessonMaterialDownloadRoleAllowed() for the actual gate. */
class LessonMaterialAccessController extends Controller
{
    public function form(Request $request)
    {
        if (!in_array((int) $request->user()->role_id, [RoleEnum::SUPERADMIN, RoleEnum::ADMIN], true)) {
            abort(403);
        }

        $roles = Role::active()
            ->whereNotIn('id', [RoleEnum::SUPERADMIN, RoleEnum::ADMIN])
            ->orderBy('name')
            ->get();
        $allowed = lessonMaterialDownloadAllowedRoleIds();

        return view('backend.lesson-material-access.form', compact('roles', 'allowed'));
    }

    public function update(Request $request)
    {
        if (!in_array((int) $request->user()->role_id, [RoleEnum::SUPERADMIN, RoleEnum::ADMIN], true)) {
            abort(403);
        }

        $roleIds = array_map('intval', (array) $request->input('role_ids', []));
        Setting::updateOrCreate(['name' => 'lesson_material_download_allowed_roles'], ['value' => $roleIds]);

        return back()->with('deploySuccess', 'Updated who can download lesson materials and files.');
    }
}
