{{--
    A lesson's Resources, manageable right here (Units & Modules) instead of
    only from Course Details or the full lesson Edit screen - list with
    Download/Delete, plus an "Add" mini-form. Expects $lesson (a
    ProgramClass with its materials loaded or lazy-loadable).
--}}
<div class="ps-3 pt-2" style="font-size: 12px;" onclick="event.stopPropagation();">
    <p class="fw-bold mb-1" style="font-size: 12px;">Resources ({{ $lesson->materials->count() }})</p>

    @forelse ($lesson->materials as $m)
        <div class="d-flex align-items-center justify-content-between" style="padding: 3px 0; border-bottom: 1px solid #f1f5f9;">
            <span>{{ $m->storage_key ? '📄' : '🔗' }} {{ $m->label }}</span>
            <span class="d-flex align-items-center gap-2">
                <a href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener">Download</a>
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
        <div class="ot_fileUploader left-side" style="max-width:200px;">
            <input class="form-control ot-input form-control-sm" type="text" value="" placeholder="No file chosen" readonly>
            <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
            <input type="file" class="d-none" name="file">
        </div>
        <button type="submit" class="btn btn-sm ot-btn-primary">Add</button>
    </form>
</div>
