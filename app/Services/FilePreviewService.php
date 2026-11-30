<?php

namespace App\Services;

/** Turns a file's real (signed, temporary) URL into something a browser
 *  can actually render inline, instead of forcing a download. PDFs and
 *  images are native - the browser just shows them. Word/PowerPoint/Excel
 *  can't render in a browser at all, so those go through Microsoft's own
 *  free Office Viewer (view.officeapps.live.com), which fetches the file
 *  from the URL we give it and renders it as a page we can embed - the
 *  same trick many apps use for Office files with no server-side
 *  conversion needed. A plain pasted link (no uploaded file, so no real
 *  file extension to go on) that points at YouTube/Vimeo embeds as video;
 *  any other plain link just offers itself as an "Open" link, since most
 *  other sites refuse to be embedded in someone else's page. Anything else
 *  (zip, etc.) has no preview story; Download is still the only option for
 *  those. */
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
    private const VIDEO_EXTENSIONS  = ['mp4', 'webm', 'mov', 'm4v'];

    /** $description: a teacher's own note on this resource (see
     *  ProgramClassMaterial::description) - shown in the preview pane
     *  alongside whatever else this resolves to, or on its own if this
     *  resource has no file/link at all (purely instructions).
     *  @return array{type:string,url?:string,description?:string} */
    public function resolve(?string $fileUrl, ?string $nameForExtension, ?string $description = null): array
    {
        if (!$fileUrl) {
            return ['type' => $description ? 'text' : 'none', 'description' => $description];
        }

        $ext = strtolower((string) pathinfo((string) $nameForExtension, PATHINFO_EXTENSION));

        if ($ext === 'pdf') {
            return ['type' => 'pdf', 'url' => $fileUrl, 'description' => $description];
        }

        if (in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return ['type' => 'image', 'url' => $fileUrl, 'description' => $description];
        }

        if (in_array($ext, self::VIDEO_EXTENSIONS, true)) {
            return ['type' => 'video_file', 'url' => $fileUrl, 'description' => $description];
        }

        if (in_array($ext, self::PRESENTATION_EXTENSIONS, true)) {
            return ['type' => 'slides', 'url' => 'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($fileUrl), 'description' => $description];
        }

        if (in_array($ext, self::OFFICE_EXTENSIONS, true)) {
            return ['type' => 'office', 'url' => 'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($fileUrl), 'description' => $description];
        }

        // No real file extension to go on at all - this is a plain pasted
        // link (a material with a url but no storage_key), not an uploaded
        // file we failed to recognise. Try to embed it as video; otherwise
        // it's just an open-able link.
        if ($ext === '') {
            $embedUrl = $this->youtubeEmbedUrl($fileUrl) ?? $this->vimeoEmbedUrl($fileUrl);
            if ($embedUrl) {
                return ['type' => 'video', 'url' => $embedUrl, 'description' => $description];
            }

            return ['type' => 'link', 'url' => $fileUrl, 'description' => $description];
        }

        return ['type' => 'unsupported', 'description' => $description];
    }

    private function youtubeEmbedUrl(string $url): ?string
    {
        if (!preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})#i', $url, $m)) {
            return null;
        }

        return 'https://www.youtube.com/embed/' . $m[1];
    }

    private function vimeoEmbedUrl(string $url): ?string
    {
        if (!preg_match('#vimeo\.com/(\d+)#i', $url, $m)) {
            return null;
        }

        return 'https://player.vimeo.com/video/' . $m[1];
    }
}
