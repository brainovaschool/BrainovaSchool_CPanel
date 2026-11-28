<?php

namespace App\Http\Controllers\ClassContent;

use App\Http\Controllers\Controller;
use App\Models\ClassContent\ClassContentMaterial;
use App\Services\B2Storage;

class ClassContentMaterialController extends Controller
{
    /** The signed-URL middleware is still the base access control (see
     *  routes/class-content.php), but download access can additionally be
     *  restricted by role via Lesson Materials -> Download Access - see
     *  lessonMaterialDownloadRoleAllowed(). */
    public function download($material, B2Storage $storage)
    {
        $user = auth()->user();
        if (!lessonMaterialDownloadRoleAllowed($user ? (int) $user->role_id : null)) {
            abort(403, "Your role doesn't have download access to this file. Ask your administrator.");
        }

        $row = ClassContentMaterial::find($material);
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
}
