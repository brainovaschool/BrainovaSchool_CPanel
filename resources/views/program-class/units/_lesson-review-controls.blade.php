{{--
    A lesson's review-status badge + "Submit for review" button, shown
    right on its Units & Modules row - same submit action as the full
    lesson Edit screen's own button (program-class.submit), just reachable
    without opening that screen first. Expects $lesson (a ProgramClass).
--}}
<span class="badge" style="font-size:10px; font-weight:700; padding:2px 7px; border-radius:999px; background: {{ $lesson->isApproved() ? '#dcfce7' : '#fef3c7' }}; color: {{ $lesson->isApproved() ? '#166534' : '#92400e' }};">
    {{ \App\Models\WebsiteSetup\ProgramClass::REVIEW_STATUSES[$lesson->review_status] ?? $lesson->review_status }}
</span>
@if ($lesson->isEditableByTeacher())
    <form action="{{ route('program-class.submit', $lesson->id) }}" method="post" class="d-inline" onsubmit="return confirm('Submit this lesson for review? You won\'t be able to edit it until a coordinator reviews it.');">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px;">Submit for review</button>
    </form>
@endif
