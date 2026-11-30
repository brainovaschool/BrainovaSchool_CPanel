<?php

namespace App\Models\WebsiteSetup;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class ProgramClassMaterial extends BaseModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_visible'       => 'boolean',
        'visible_to_staff' => 'boolean',
        'allow_download'   => 'boolean',
    ];

    public function programClass(): BelongsTo
    {
        return $this->belongsTo(ProgramClass::class, 'program_class_id');
    }

    /** is_visible means "visible to students" (the name predates
     *  visible_to_staff below, kept as-is to avoid a disruptive column
     *  rename) - hidden from students via the toggle on this resource
     *  without deleting it. An admin always sees it either way. */
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    /** "Visible to teacher & coordinator" - the other, independent
     *  audience. A resource can be shown to staff but not students (e.g.
     *  Teacher Notes), or hidden from everyone but admin, or both/neither. */
    public function scopeVisibleToStaff($query)
    {
        return $query->where('visible_to_staff', true);
    }

    /** Mirrors ClassContentMaterial::downloadUrl() - a short-lived link that
     *  resolves to the uploaded file (via Backblaze) or the plain pasted
     *  link, whichever this material has. */
    public function downloadUrl(): string
    {
        return URL::temporarySignedRoute('program-class-material.download', now()->addMinutes(15), ['material' => $this->id]);
    }
}
