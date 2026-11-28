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
                        <input type="file" name="zip_file" accept=".zip" class="form-control ot-input" required>
                    </div>
                    <button type="submit" class="btn ot-btn-primary">Import lessons</button>
                    <a href="{{ route('program-class.create', $data['program']->id) }}" class="btn btn-outline-secondary">Cancel</a>
                </form>
            </div>
        </div>

    </div>
@endsection
