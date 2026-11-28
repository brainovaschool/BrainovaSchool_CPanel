@extends('backend.master')
@section('title')
    {{ @$data['title'] }}
@endsection
@section('content')
    <div class="page-content">

        <div class="page-header">
            <div class="row">
                <div class="col-sm-6">
                    <h4 class="bradecrumb-title mb-1">{{ $data['title'] }}</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('program-class.create', $data['program']->id) }}">{{ $data['program']->title }}</a></li>
                        <li class="breadcrumb-item active">Bulk Import Lessons</li>
                    </ol>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Please fix the following before importing:</strong>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card ot-card mb-3">
            <div class="card-body">
                <h5 class="mb-2">How this works</h5>
                <p class="text-secondary mb-2" style="font-size: 14px;">
                    Upload one <strong>.zip</strong> file and every lesson in it gets added to <strong>{{ $data['program']->title }}</strong> in one go, instead of filling the single-lesson form over and over. The zip should contain:
                </p>
                <ul class="text-secondary mb-3" style="font-size: 14px;">
                    <li><code>lessons.csv</code> — one row per lesson, with columns <code>serial</code>, <code>title</code>, <code>date</code> (optional), <code>description</code> (optional), <code>video_url</code> (optional). <code>serial</code> sets the lesson order and is how <code>materials.csv</code> knows which lesson a file belongs to.</li>
                    <li><code>materials.csv</code> (optional) — one row per material/file, with columns <code>serial</code> (which lesson it belongs to), <code>label</code> (what it's called on the page), and <code>file</code> — either the exact filename of a document inside the <code>files</code> folder below, or a plain web link starting with http(s)://.</li>
                    <li>a <code>files</code> folder containing the actual documents/slides that <code>materials.csv</code>'s <code>file</code> column points to.</li>
                </ul>
                <a href="{{ route('program-class.bulk-sample-zip') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-download"></i> Download a working sample zip
                </a>
            </div>
        </div>

        <div class="card ot-card">
            <div class="card-body">
                <form action="{{ route('program-class.bulk-store', $data['program']->id) }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Zip file</label>
                        <div class="ot_fileUploader left-side mb-1">
                            <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                            <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-lg ot-btn-primary">Browse</span></button>
                            <input type="file" class="d-none" name="zip_file" accept=".zip">
                        </div>
                    </div>
                    <button type="submit" class="btn ot-btn-primary">Import lessons</button>
                    <a href="{{ route('program-class.create', $data['program']->id) }}" class="btn btn-outline-secondary">Cancel</a>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('script')
<script>
(function () {
    // Same "Browse" file-picker convention as the single-lesson form
    // (program-class._form) - the theme's own main.js hides every
    // input[type=file] on the page, so the visible placeholder + Browse
    // button pair is what the user actually sees and clicks.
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
})();
</script>
@endpush
