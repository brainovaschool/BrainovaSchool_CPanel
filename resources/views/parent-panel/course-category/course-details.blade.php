{{--
    Parent-facing Course Details - deliberately its OWN view, not the
    student's lesson-by-lesson Resources list (lesson plans, presentations,
    worksheets etc. never reach a parent's screen): just which lesson their
    child is on and how they're scoring overall. See
    _progress-summary-block.blade.php for the actual content.
--}}
@extends('parent-panel.partials.master')

@section('title')
{{ $data['title'] }}
@endsection

@section('content')
<div class="page-content">
    <div class="sp-cat-page">
        @include('parent-panel.course-category._progress-summary-block')
    </div>
</div>
@endsection
