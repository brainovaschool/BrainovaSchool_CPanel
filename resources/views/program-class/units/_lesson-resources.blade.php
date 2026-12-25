{{--
    A lesson's Resources, manageable right here (Units & Modules) instead of
    only from Course Details or the full lesson Edit screen - list with
    Download/Delete/visibility toggle/order, plus an "Add" mini-form.
    Expects $lesson (a ProgramClass with its materials loaded or
    lazy-loadable).
--}}
<div class="ps-3 pt-2" style="font-size: 12px;">
    <p class="fw-bold mb-1" style="font-size: 12px;">Resources ({{ $lesson->materials->count() }})</p>

    @if ($lesson->materials->isNotEmpty())
        {{-- Sets one visibility field for every Resource in this lesson at
             once - quicker than ticking each one's own checkboxes when
             there are several. See ProgramClassMaterialController::
             bulkSetVisibility(). --}}
        <div class="d-flex align-items-center gap-2 flex-wrap mb-2" style="font-size: 11px;">
            <span class="text-secondary">Bulk for this lesson:</span>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="students" data-value="1">Show all to students</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="students" data-value="0">Hide all from students</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="staff" data-value="1">Show all to staff</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="staff" data-value="0">Hide all from staff</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="download" data-value="1">Allow downloads (students)</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="download" data-value="0">Block downloads (students)</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="download_staff" data-value="1">Allow downloads (staff)</button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="lesson" data-id="{{ $lesson->id }}" data-field="download_staff" data-value="0">Block downloads (staff)</button>
        </div>
    @endif

    @forelse ($lesson->materials->sortBy('sort_order') as $m)
        @php
            // Dim a row to show at a glance how hidden it is: fully shown,
            // hidden from exactly one audience, or hidden from both
            // (everyone but admin).
            $lr_opacity = ($m->is_visible && $m->visible_to_staff) ? '1' : (($m->is_visible || $m->visible_to_staff) ? '.65' : '.35');
        @endphp
        <div class="cc-res-row d-flex align-items-start justify-content-between gap-2" style="padding: 4px 0; border-bottom: 1px solid #f1f5f9; opacity: {{ $lr_opacity }};">
            <span>
                {{ $m->storage_key ? '📄' : ($m->url ? '🔗' : '📝') }} {{ $m->label }}
                @if ($m->description)
                    <br><small class="text-secondary">{{ \Illuminate\Support\Str::limit($m->description, 100) }}</small>
                @endif
            </span>
            <span class="d-flex align-items-center gap-2 flex-shrink-0 flex-wrap">
                <input type="number" min="0" class="form-control form-control-sm sort-order-input" value="{{ $m->sort_order }}" style="width:55px;" title="Display order" data-order-url="{{ route('program-class-material.update-order', $m->id) }}">
                <label class="d-flex align-items-center gap-1 mb-0" title="Visible to students">
                    <input type="checkbox" class="visibility-toggle-checkbox" data-field="students" data-toggle-url="{{ route('program-class-material.toggle-visibility', $m->id) }}" {{ $m->is_visible ? 'checked' : '' }}>
                    <span style="font-size: 11px;">Students</span>
                </label>
                <label class="d-flex align-items-center gap-1 mb-0" title="Visible to teacher & coordinator">
                    <input type="checkbox" class="visibility-toggle-checkbox" data-field="staff" data-toggle-url="{{ route('program-class-material.toggle-visibility', $m->id) }}" {{ $m->visible_to_staff ? 'checked' : '' }}>
                    <span style="font-size: 11px;">Staff</span>
                </label>
                <label class="d-flex align-items-center gap-1 mb-0" title="Shows a Download link/button to students - off still allows previewing">
                    <input type="checkbox" class="visibility-toggle-checkbox" data-field="download" data-toggle-url="{{ route('program-class-material.toggle-visibility', $m->id) }}" {{ $m->allow_download ? 'checked' : '' }}>
                    <span style="font-size: 11px;">Download (students)</span>
                </label>
                <label class="d-flex align-items-center gap-1 mb-0" title="Shows a Download link/button to teacher & coordinator - off still allows previewing">
                    <input type="checkbox" class="visibility-toggle-checkbox" data-field="download_staff" data-toggle-url="{{ route('program-class-material.toggle-visibility', $m->id) }}" {{ $m->allow_download_staff ? 'checked' : '' }}>
                    <span style="font-size: 11px;">Download (staff)</span>
                </label>
                {{-- Turns this Resource into something students submit
                     work for and get graded on - see ProgramClass::
                     gradableItems()/ProgramClassMaterial::isGradable().
                     Only a lesson's own Resource can be made gradable
                     (this partial is only ever used for those, never a
                     Module's/Unit's own). --}}
                <label class="d-flex align-items-center gap-1 mb-0" title="Students submit work for this; you grade it on the Progress tab's Grade page">
                    <input type="checkbox" class="gradable-toggle-checkbox" data-gradable-url="{{ route('program-class-material.set-gradable', $m->id) }}" {{ $m->is_gradable ? 'checked' : '' }}>
                    <span style="font-size: 11px;">Gradable</span>
                </label>
                <input type="number" min="0" step="0.01" class="form-control form-control-sm gradable-max-marks-input" data-gradable-url="{{ route('program-class-material.set-gradable', $m->id) }}" placeholder="Max marks" style="width:85px; display:{{ $m->is_gradable ? 'inline-block' : 'none' }};" value="{{ $m->max_marks }}">
                {{-- No allow_download gate here - this page is already
                     management-only (authorizeProgram()), and whoever
                     maintains this content needs to be able to download it
                     to edit and re-upload, regardless of what students/
                     staff are allowed to download on Course Details. --}}
                @if ($m->storage_key || $m->url)
                    <a href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener">Download</a>
                @endif
                <form action="{{ route('program-class-material.destroy', $m->id) }}" method="post" onsubmit="return confirm('Remove this resource?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 10px;">Delete</button>
                </form>
            </span>
        </div>
    @empty
        <p class="text-secondary mb-1" style="font-size: 12px;">No resources yet.</p>
    @endforelse

    <form action="{{ route('program-class-material.quick-add', $lesson->id) }}" method="post" enctype="multipart/form-data" class="d-flex align-items-center gap-2 flex-wrap mt-2">
        @csrf
        <input type="text" name="label" class="form-control form-control-sm" placeholder="Label" style="max-width:140px;" required>
        <input type="text" name="url" class="form-control form-control-sm" placeholder="Link (optional)" style="max-width:160px;">
        <input type="text" name="description" class="form-control form-control-sm" placeholder="Instructions (optional - can stand alone, no file/link needed)" style="max-width:260px;">
        <div class="ot_fileUploader left-side" style="max-width:200px;">
            <input class="form-control ot-input form-control-sm" type="text" value="" placeholder="No file chosen" readonly>
            <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
            <input type="file" class="d-none" name="file">
        </div>
        <button type="submit" class="btn btn-sm ot-btn-primary">Add</button>
    </form>
</div>
