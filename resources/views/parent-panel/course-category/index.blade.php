{{--
    Parent-facing "Course Details" entry page - pick a child (same button
    row as Class Content/Homework), then pick one of their enrolled
    courses, grouped by category, to open its Course Details page
    (read-only - see course-details.blade.php).
--}}
@extends('parent-panel.partials.master')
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
                        <li class="breadcrumb-item">{{ $data['title'] }}</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="card ot-card mb-3">
            <div class="card-body">
                <h6 class="mb-2">Select your child</h6>
                <form action="{{ route('parent-panel-course.search') }}" method="post" id="pcc">
                    @csrf
                    <input type="hidden" name="student" id="pcc_sel_student">

                    @if ($data['students']->isNotEmpty())
                        <div class="d-flex gap-2 flex-wrap">
                            @foreach ($data['students'] as $child)
                                <button type="button"
                                    class="btn {{ $data['student'] && $data['student']->id == $child->id ? 'ot-btn-primary' : 'btn-outline-secondary' }}"
                                    onclick="document.getElementById('pcc_sel_student').value={{ $child->id }};document.getElementById('pcc').submit();">
                                    {{ $child->first_name }} {{ $child->last_name }}
                                </button>
                            @endforeach
                        </div>
                    @else
                        <p class="text-secondary mb-0">No children are linked to this account. Please contact the school administrator.</p>
                    @endif
                </form>
            </div>
        </div>

        @if ($data['student'])
            <p class="text-secondary mb-3">{{ $data['student']->first_name }}'s enrolled courses - open one to see its lessons, resources and grades.</p>

            @if ($data['byCategory']->isEmpty())
                <div class="card ot-card">
                    <div class="card-body text-center">
                        <img src="{{ asset('images/no_data.svg') }}" alt="" class="mb-primary" width="100">
                        <p class="mb-0">Not enrolled in any course yet.</p>
                    </div>
                </div>
            @else
                @foreach ($data['byCategory'] as $categoryName => $rows)
                    <h6 class="mb-2">{{ $categoryName }}</h6>
                    <div class="row g-3 mb-3">
                        @foreach ($rows as $row)
                            <div class="col-md-6 col-lg-4">
                                <div class="card ot-card h-100 pcc-course-card">
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="mb-3">{{ $row['program']->title }}</h5>
                                        <a href="{{ $row['url'] }}" class="btn btn-sm ot-btn-primary mt-auto align-self-start">Course Details</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            @endif
        @endif
    </div>
@endsection

@push('css')
<style>
    .pcc-course-card { border-top: 3px solid #2563eb; }
</style>
@endpush
