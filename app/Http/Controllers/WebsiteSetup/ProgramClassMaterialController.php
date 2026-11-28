<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\ProgramClassMaterial;
use App\Services\B2Storage;
use App\Services\FilePreviewService;

class ProgramClassMaterialController extends Controller
{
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

        return response()->json($preview->resolve($fileUrl, $row->original_filename ?: $row->label));
    }
}
