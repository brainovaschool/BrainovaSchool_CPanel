{{--
    A Module's or Unit's own Resources (e.g. "Module 1.4 test", "Unit 1
    test"/"Final assessment") - the same list/add/visibility/delete
    pattern as a Lesson's own Resources panel (_lesson-resources.blade.php),
    just without that one's "bulk for this lesson/module" buttons (those
    bulk-toggle a Module's LESSONS' own resources, a different set from
    this). Expects $owner (a ProgramModule or ProgramUnit, with its own
    materials loaded or lazy-loadable) and $addRoute (the quick-add route
    name for that owner's type - see ProgramClassMaterialController::
    quickAddToModule()/quickAddToUnit()).
--}}
<div class="ps-3 pt-2" style="font-size: 12px;">
    <p class="fw-bold mb-1" style="font-size: 12px;">Resources ({{ $owner->materials->count() }})</p>

    @forelse ($owner->materials->sortBy('sort_order') as $m)
        @php
            $or_opacity = ($m->is_visible && $m->visible_to_staff) ? '1' : (($m->is_visible || $m->visible_to_staff) ? '.65' : '.35');
        @endphp
        <div class="cc-res-row d-flex align-items-start justify-content-between gap-2" style="padding: 4px 0; border-bottom: 1px solid #f1f5f9; opacity: {{ $or_opacity }};">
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

    <form action="{{ route($addRoute, $owner->id) }}" method="post" enctype="multipart/form-data" class="d-flex align-items-center gap-2 flex-wrap mt-2">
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
