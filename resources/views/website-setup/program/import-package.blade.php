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
                        <li class="breadcrumb-item active">Import Course Package</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="card ot-card">
            <div class="card-body">
                <p class="text-secondary">
                    Upload the website package the Brainova Course Designer exports when a course is Approved -
                    a zip with <code>program.csv</code> (one row) and <code>curriculum.csv</code>, optionally
                    <code>materials.csv</code> and a <code>files/</code> folder. This builds or updates the whole
                    course page in one go: the program itself, then its units, modules and lessons. Safe to
                    re-upload a refined package - it updates, never duplicates.
                </p>

                @if (session('danger'))
                    <div class="alert alert-danger">{{ session('danger') }}</div>
                @endif

                <form action="{{ route('program-import.package-import') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3" style="max-width:420px;">
                        <label class="form-label">Course package (.zip)</label>
                        <input type="file" name="package_file" class="form-control" accept=".zip" required>
                        @error('package_file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn ot-btn-primary">Import package</button>
                </form>

                <hr>
                <p class="text-secondary mb-0" style="font-size:.85rem;">
                    Importing many programs at once from plain CSV rows (no curriculum)? Use
                    <a href="{{ route('program-import.create') }}">Import Programs (CSV)</a> instead.
                </p>
            </div>
        </div>
    </div>
@endsection
