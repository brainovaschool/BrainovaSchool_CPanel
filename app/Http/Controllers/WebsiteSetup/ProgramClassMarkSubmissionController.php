<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Models\WebsiteSetup\ProgramClassMark;
use App\Services\B2Storage;

class ProgramClassMarkSubmissionController extends Controller
{
    /** No role/guard check here on purpose - mirrors ProgramClassMaterialController.
     *  The signed-URL middleware is the access control; this just resolves
     *  the mark's submission to wherever its actual file lives. $index
     *  picks one entry of a 'material_{id}' mark's (possibly several)
     *  submission_files - omitted, this falls back to the old single
     *  submission_link_url/submission_storage_key pair every other mark
     *  still uses (see ProgramClassMark::submissionEntries()). */
    public function download($mark, B2Storage $storage, $index = null)
    {
        $row = ProgramClassMark::find($mark);
        if (!$row) {
            abort(404);
        }

        if ($index !== null) {
            $entry = $row->submissionEntries()[(int) $index] ?? null;
            if (!$entry) {
                abort(404);
            }

            if (!empty($entry['storage_key'])) {
                $url = $storage->temporaryDownloadUrl($entry['storage_key']);
                if (!$url) {
                    abort(503, 'File storage is temporarily unavailable.');
                }
                return redirect()->away($url);
            }

            if (!empty($entry['link_url'])) {
                return redirect()->away($entry['link_url']);
            }

            abort(404);
        }

        if ($row->submission_storage_key) {
            $url = $storage->temporaryDownloadUrl($row->submission_storage_key);
            if (!$url) {
                abort(503, 'File storage is temporarily unavailable.');
            }
            return redirect()->away($url);
        }

        if ($row->submission_link_url) {
            return redirect()->away($row->submission_link_url);
        }

        abort(404);
    }
}
