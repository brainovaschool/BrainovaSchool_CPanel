@extends('backend.master')
@section('title')
    {{ @$data['title'] }}
@endsection

@push('script')
<script>
    // Same ".ot_fileUploader" Browse-button pattern used elsewhere - the
    // theme's own main.js hides every <input type="file">, so the visible
    // placeholder + Browse button are what actually trigger it.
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
            <div class="row">
                <div class="col-sm-6">
                    <h4 class="bradecrumb-title mb-1">{{ $data['title'] }}</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('program.index') }}">{{ ___('settings.programs') }}</a></li>
                        <li class="breadcrumb-item active">{{ ___('common.edit') }}</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="card ot-card mb-3">
            <div class="card-body">
                <h5 class="mb-1"><i class="fa-solid fa-file-csv me-1"></i> Upload program CSV</h5>
                <p class="text-secondary mb-2" style="font-size:.85rem;">
                    Fills in this program's fields below from one CSV row - the content fields (Title, Badge, Description, Age Range, Grade,
                    Lessons, Duration, Format, Meta Description, Overview Paragraphs, Highlights, Course Objectives, Course Learning Outcomes)
                    and, if the file has them, Category, Focus Area, Teachers, Status, Level, Price, dates, Class days/time, Image and the
                    admin-only pricing fields too. A blank cell leaves that field as it already is, so either the short original file or the
                    full column set is safe to upload - and an invalid value (e.g. an unknown category) is skipped and reported without
                    blocking the rest. Link to Class Content and Students still stay as you set them here.
                    <a href="{{ route('program.info-sample-csv') }}">Download the column format</a>.
                </p>
                <form action="{{ route('program.import-info', $data['program']->id) }}" method="post" enctype="multipart/form-data" class="d-flex align-items-center gap-2 flex-wrap">
                    @csrf
                    <div class="ot_fileUploader left-side mb-1" style="max-width: 360px;">
                        <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                        <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-lg ot-btn-primary">Browse</span></button>
                        <input type="file" class="d-none" name="info_file" accept=".csv,.txt" required>
                    </div>
                    <button type="submit" class="btn ot-btn-primary">Import</button>
                </form>
            </div>
        </div>

        <div class="card ot-card">
            <div class="card-body">
                <form action="{{ route('program.update', $data['program']->id) }}" enctype="multipart/form-data" method="post">
                    @csrf
                    @method('PUT')
                    @include('website-setup.program._form')
                </form>
            </div>
        </div>
    </div>
@endsection
