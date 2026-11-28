@extends('backend.master')

@section('title')
    Lesson Materials - Download Access
@endsection

@section('content')
    <div class="table-content table-basic mt-20">
        <div class="card shadow-sm rounded-4 mb-4">
            <div class="card-header bg-light p-4 rounded-top-4">
                <h4 class="mb-0"><i class="fa-solid fa-lock me-2 text-primary"></i>Who can download lesson materials and files</h4>
            </div>
            <div class="card-body p-4">
                @if (session('deploySuccess'))
                    <div class="alert alert-success">{{ session('deploySuccess') }}</div>
                @endif

                <p class="text-muted">
                    This covers every lesson's files - Lesson Plan, Slides, Classwork, Homework and the
                    rest - across both Academics Boost / Course Catalogue lessons and regular Class Content.
                    Administrators always have download access. Check every other role below that should
                    be allowed to download these files.
                </p>
                <p class="text-muted">
                    Leave every box unchecked and nothing changes yet - downloads stay open to everyone,
                    same as before this page existed. Save once you've picked the roles you actually want.
                </p>

                <form method="POST" action="{{ route('lesson-material-access.update') }}" class="mt-4">
                    @csrf
                    @forelse ($roles as $role)
                        <div class="form-check mb-2">
                            <input type="checkbox" name="role_ids[]" value="{{ $role->id }}"
                                   id="role_{{ $role->id }}" class="form-check-input"
                                   {{ $allowed !== null && in_array((int) $role->id, $allowed, true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="role_{{ $role->id }}">{{ $role->name }}</label>
                        </div>
                    @empty
                        <p class="text-muted">No other roles found.</p>
                    @endforelse

                    @if ($allowed === null)
                        <p class="text-muted mt-2" style="font-size: 13px;">
                            <i class="fa-solid fa-circle-info me-1"></i>Not configured yet - every role above
                            currently has download access. Saving this form (even with everything left
                            unchecked) switches on the restriction.
                        </p>
                    @endif

                    <button type="submit" class="btn ot-btn-primary mt-3">Save</button>
                </form>
            </div>
        </div>
    </div>
@endsection
