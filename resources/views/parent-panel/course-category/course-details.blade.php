{{--
    Parent-facing Course Details - same page/partials a student sees for
    their own course (student-panel.course-category._course-details-block),
    read-only: no Download link anywhere and no submit-work form, since a
    parent is only looking, not acting for their child (see $readOnly/
    $previewRouteName in that partial). Everything else - lessons,
    Resources list, scores, submission status, in-browser preview - is
    identical.
--}}
@extends('parent-panel.partials.master')

@section('title')
{{ $data['title'] }}
@endsection

@section('content')
<div class="page-content">
    <div class="sp-cat-page">
        @include('student-panel.course-category._course-details-block', [
            'readOnly' => true,
            'previewRouteName' => 'parent-panel-course.material-preview-url',
        ])
    </div>
</div>
@endsection
