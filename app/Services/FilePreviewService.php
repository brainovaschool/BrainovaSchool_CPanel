<?php

namespace App\Services;

/** Turns a file's real (signed, temporary) URL into something a browser
 *  can actually render inline, instead of forcing a download. PDFs and
 *  images are native - the browser just shows them. Word/PowerPoint/Excel
 *  can't render in a browser at all, so those go through Microsoft's own
 *  free Office Viewer (view.officeapps.live.com), which fetches the file
 *  from the URL we give it and renders it as a page we can embed - the
 *  same trick many apps use for Office files with no server-side
 *  conversion needed. Anything else (zip, etc.) has no preview story;
 *  Download is still the only option for those. */
class FilePreviewService
{
    // Slides get their own type (not lumped into OFFICE_EXTENSIONS) because
    // the embed viewer letterboxes a presentation's 16:9 canvas inside
    // whatever box it's given - the caller needs to know "this one's a
    // slide deck" to size that box to match, instead of stretching it full
    // width with black bars either side.
    private const PRESENTATION_EXTENSIONS = ['ppt', 'pptx'];
    private const OFFICE_EXTENSIONS = ['doc', 'docx', 'xls', 'xlsx'];
    private const IMAGE_EXTENSIONS  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /** @return array{type:string,url?:string} */
    public function resolve(?string $fileUrl, ?string $nameForExtension): array
    {
        if (!$fileUrl) {
            return ['type' => 'none'];
        }

        $ext = strtolower((string) pathinfo((string) $nameForExtension, PATHINFO_EXTENSION));

        if ($ext === 'pdf') {
            return ['type' => 'pdf', 'url' => $fileUrl];
        }

        if (in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return ['type' => 'image', 'url' => $fileUrl];
        }

        if (in_array($ext, self::PRESENTATION_EXTENSIONS, true)) {
            return ['type' => 'slides', 'url' => 'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($fileUrl)];
        }

        if (in_array($ext, self::OFFICE_EXTENSIONS, true)) {
            return ['type' => 'office', 'url' => 'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($fileUrl)];
        }

        return ['type' => 'unsupported'];
    }
}
