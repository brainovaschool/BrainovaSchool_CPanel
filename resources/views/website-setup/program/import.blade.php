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
                        <li class="breadcrumb-item"><a href="{{ route('program.index') }}">{{ ___('settings.programs') }}</a></li>
                        <li class="breadcrumb-item active">Import (CSV)</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="card ot-card">
            <div class="card-body">
                <p class="text-secondary">
                    Upload a CSV where each row is one whole program (38 columns - category, teachers, schedule,
                    price and more, not just the content fields). A row is matched to an existing program by its
                    exact title; no match creates a new one, left <strong>unpublished</strong> unless its
                    <code>published</code> column says <code>yes</code>. You'll see a preview of what will change
                    before anything is saved.
                </p>
                <p><a href="{{ route('program.info-sample-csv') }}"><i class="fa-solid fa-download"></i> Download the column format</a></p>

                @if (session('danger'))
                    <div class="alert alert-danger">{{ session('danger') }}</div>
                @endif

                <form action="{{ route('program-import.preview') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3" style="max-width:420px;">
                        <label class="form-label">CSV file</label>
                        <input type="file" name="programs_file" class="form-control" accept=".csv,.txt" required>
                        @error('programs_file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn ot-btn-primary">Preview import</button>
                </form>

                <hr>
                <p class="text-secondary mb-0" style="font-size:.85rem;">
                    Looking to build a whole course page (program + units/modules/lessons) from the Course
                    Designer's exported package? Use <a href="{{ route('program-import.package-form') }}">Import Course Package</a> instead.
                </p>
            </div>
        </div>
    </div>
@endsection
