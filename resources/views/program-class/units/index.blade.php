@extends('backend.master')
@section('title')
    {{ @$data['title'] }}
@endsection

@push('script')
<script>
    // Same ".ot_fileUploader" Browse-button pattern as program-class/_form.blade.php -
    // the theme's own main.js hides every <input type="file"> on the page, so the
    // visible placeholder + Browse button are what actually trigger it.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.ot-browse-btn');
        if (!btn) return;
        var input = btn.closest('.ot_fileUploader')?.querySelector('input[type="file"]');
        if (input) input.click();
    });
    document.addEventListener('change', function (e) {
        if (!e.target.matches('.ot_fileUploader input[type="file"]')) return;
        var placeholder = e.target.closest('.ot_fileUploader')?.querySelector('input[type="text"]');
        if (placeholder && e.target.files && e.target.files[0]) {
            placeholder.value = e.target.files[0].name;
        }
    });
</script>
@endpush

@section('content')
<div class="page-content">

    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm-8">
                <h4 class="bradecrumb-title mb-1">Units &amp; Modules</h4>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                    <li class="breadcrumb-item active">{{ $data['program']->title }}</li>
                </ol>
            </div>
            <div class="col-sm-4 text-end">
                <a href="{{ route('program-class.create', $data['program']->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-plus"></i> Add a lesson
                </a>
                <a href="{{ route('program-class.bulk-create', $data['program']->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-file-zipper"></i> Bulk import
                </a>
                <a href="{{ route('program.edit', $data['program']->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Program
                </a>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following before saving:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p class="text-secondary mb-4" style="font-size: 14px;">
        Group this course's lessons into Units and, inside each, Modules — this is entirely optional.
        A lesson not assigned to a Module keeps showing in a plain flat list on Course Details, exactly as it does today.
        Assign a lesson to a Module from that lesson's own Edit screen.
    </p>

    <div class="card ot-card mb-4">
        <div class="card-body">
            <h5 class="mb-1"><i class="fa-solid fa-file-csv me-1"></i> Upload curriculum</h5>
            <p class="text-secondary mb-2" style="font-size:.85rem;">
                Upload a CSV (text only) or a zip to create or update this program's Units, Modules and Lessons in one go, instead of typing them in by hand below.
                A zip also attaches Resources: a <code>curriculum.csv</code> (same columns as the plain CSV) at its top level, plus an optional <code>materials.csv</code>
                (columns: lesson, label, file) and a <code>files/</code> folder — same shape as the course-level "Bulk import" zip, just matching a lesson by its title instead of a serial number.
                Matches by exact title to update what's already here rather than duplicate it — re-uploading a refined version of the same file is safe.
                <a href="{{ route('program-unit.sample-csv') }}">Download the column format</a>.
            </p>
            <form action="{{ route('program-unit.import', $data['program']->id) }}" method="post" enctype="multipart/form-data" class="d-flex align-items-center gap-2 flex-wrap">
                @csrf
                <div class="ot_fileUploader left-side mb-1" style="max-width: 360px;">
                    <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                    <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-lg ot-btn-primary">Browse</span></button>
                    <input type="file" class="d-none" name="curriculum_file" accept=".csv,.txt,.zip" required>
                </div>
                <button type="submit" class="btn ot-btn-primary">Import</button>
            </form>
        </div>
    </div>

    <div class="card ot-card mb-4">
        <div class="card-body">
            <details>
                <summary style="cursor:pointer; font-weight: 700;"><i class="fa-solid fa-plus"></i> Add a new unit</summary>
                <form action="{{ route('program-unit.store', $data['program']->id) }}" method="post" class="mt-3">
                    @csrf
                    @include('program-class.units._unit-fields', ['unit' => null])
                    <button type="submit" class="btn ot-btn-primary mt-2">Add Unit</button>
                </form>
            </details>
        </div>
    </div>

    @forelse ($data['program']->units as $unit)
        <div class="card ot-card mb-3">
            <div class="card-body">
                <details open>
                    <summary style="cursor:pointer;">
                        <strong>Unit {{ $loop->iteration }} — {{ $unit->title }}</strong>
                    </summary>

                    <div class="mt-3">
                        <form action="{{ route('program-unit.update', $unit->id) }}" method="post">
                            @csrf
                            @method('PUT')
                            @include('program-class.units._unit-fields', ['unit' => $unit])
                            <div class="d-flex gap-2 mt-2">
                                <button type="submit" class="btn ot-btn-primary">Save Unit</button>
                            </div>
                        </form>
                        <form action="{{ route('program-unit.destroy', $unit->id) }}" method="post" class="mt-2" onsubmit="return confirm('Delete this unit? Its modules go too — any lessons in them just fall back to the flat list, nothing about the lessons themselves is touched.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete Unit</button>
                        </form>

                        <hr>
                        <p class="fw-bold mb-2" style="font-size: 14px;">Modules in this unit</p>

                        @forelse ($unit->modules as $module)
                            <details class="mb-2">
                                <summary style="cursor:pointer;">Module {{ $loop->parent->iteration }}.{{ $loop->iteration }} — {{ $module->title }}</summary>
                                <div class="mt-2 ps-3">
                                    <form action="{{ route('program-module.update', $module->id) }}" method="post">
                                        @csrf
                                        @method('PUT')
                                        @include('program-class.units._module-fields', ['module' => $module])
                                        <button type="submit" class="btn btn-sm ot-btn-primary mt-2">Save Module</button>
                                    </form>
                                    <form action="{{ route('program-module.destroy', $module->id) }}" method="post" class="mt-2" onsubmit="return confirm('Delete this module? Its lessons just fall back to the flat list — nothing about them is touched.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete Module</button>
                                    </form>

                                    <hr>
                                    <p class="fw-bold mb-2" style="font-size: 13px;">Lessons in this module ({{ $module->lessons->count() }})</p>
                                    @forelse ($module->lessons as $moduleLesson)
                                        <div class="d-flex align-items-center justify-content-between" style="font-size: 13px; padding: 4px 0; border-bottom: 1px solid #eef0f3;">
                                            <span>{{ $moduleLesson->sort_order }}. {{ $moduleLesson->title }}</span>
                                            <a href="{{ route('program-class.edit', $moduleLesson->id) }}" class="text-decoration-none">Edit</a>
                                        </div>
                                    @empty
                                        <p class="text-secondary" style="font-size: 13px;">No lessons assigned to this module yet — the CSV you imported either had no matching "lesson" column filled in for this module's rows, or none yet exist with those titles.</p>
                                    @endforelse
                                </div>
                            </details>
                        @empty
                            <p class="text-secondary" style="font-size: 13px;">No modules yet.</p>
                        @endforelse

                        <details class="mt-2">
                            <summary style="cursor:pointer; font-size: 13px;"><i class="fa-solid fa-plus"></i> Add a module to this unit</summary>
                            <form action="{{ route('program-module.store', $unit->id) }}" method="post" class="mt-2 ps-3">
                                @csrf
                                @include('program-class.units._module-fields', ['module' => null])
                                <button type="submit" class="btn btn-sm ot-btn-primary mt-2">Add Module</button>
                            </form>
                        </details>
                    </div>
                </details>
            </div>
        </div>
    @empty
        <div class="card ot-card">
            <div class="card-body text-secondary">No units added yet for {{ $data['program']->title }}.</div>
        </div>
    @endforelse

</div>
@endsection
