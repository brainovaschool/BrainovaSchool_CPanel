{{--
    This lesson's Quiz row, @include'd both nested under the Resources list
    (when there are other materials/items alongside it) and standalone (when
    the Quiz is the only thing this lesson has) - see
    _program-class-lesson.blade.php, which @include's this twice rather than
    duplicating the Upload/Mod/review markup. Expects $pc, $cd_quizUrl,
    $cd_quizIsCsv, $cd_quizCanReviewRevision, plus the other $cd_* variables
    the parent lesson partial already computed.
--}}
<div class="cc-cd-res-quiz-link{{ $cd_quiz_alone ?? false ? ' cc-cd-res-quiz-link--alone' : '' }}">
    <a href="{{ $cd_quizUrl }}" target="_blank" rel="noopener">❓ {{ $cd_quizIsCsv ? 'Preview quiz' : 'Open quiz' }} &rarr;</a>
    @if ($cd_quizIsCsv)
        {{-- Same Download affordance every other resource already has - the
             questions themselves, not just a preview, to make this
             consistent with Materials/Project/Worksheet/Assignment. --}}
        <a class="cc-cd-download-btn" href="{{ route('program-class.quiz-csv', $pc->id) }}" target="_blank" rel="noopener" title="Download CSV"><i class="fa-solid fa-circle-down"></i></a>
    @endif
    @if ($pc->hasPendingRevision('quiz'))
        <span class="cc-cd-mod-badge" title="A teacher's update is waiting for review">Mod pending</span>
    @endif
    @if ($cd_can_manage && $pc->isApproved())
        <label class="cc-cd-release-switch" title="Release to students">
            <input type="checkbox" class="cc-cd-release-toggle" data-toggle-url="{{ route('program-class-file.toggle-visibility', [$pc->id, 'quiz']) }}" {{ $pc->quiz_visible ? 'checked' : '' }}>
            <span class="cc-cd-release-track"></span>
            <span class="cc-cd-release-label">{{ $pc->quiz_visible ? 'Visible to students' : 'Hidden from students' }}</span>
        </label>
    @endif
</div>

@if ($cd_can_manage && !$pc->hasPendingRevision('quiz'))
    <details class="cc-cd-upload-details">
        <summary class="cc-cd-upload-summary" title="Upload a replacement"><i class="fa-solid fa-circle-up"></i></summary>
        <form action="{{ route('program-class-file.upload-revision', [$pc->id, 'quiz']) }}" method="post" enctype="multipart/form-data" class="cc-cd-res-add-form">
            @csrf
            <div class="ot_fileUploader left-side">
                <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
                <input type="file" class="d-none" name="pending_file">
            </div>
            <input type="text" name="pending_link_url" class="form-control ot-input" placeholder="or paste a link">
            <input type="text" name="pending_description" class="form-control ot-input" placeholder="What changed? (optional)">
            <button type="submit" class="btn btn-sm ot-btn-primary">Submit for review</button>
        </form>
        <p class="cc-cd-empty-sub">A replacement here is a new file/link only - it doesn't change the quiz's own questions. The current one stays live until this is approved.</p>
    </details>
@endif

@if ($pc->hasPendingRevision('quiz'))
    <div class="cc-cd-mod-review">
        <p class="cc-cd-desc cc-cd-desc--sm">
            Pending update
            @if ($pc->pending_quiz_description)
                &mdash; {{ $pc->pending_quiz_description }}
            @endif
            <a href="{{ route('program-class-file.pending-preview', [$pc->id, 'quiz']) }}" target="_blank" rel="noopener">Preview update &rarr;</a>
        </p>
        @if ($cd_quizCanReviewRevision)
            <form action="{{ $cd_can_approve ? route('program-class-file.admin-decide-revision', [$pc->id, 'quiz']) : route('program-class-file.coordinator-decide-revision', [$pc->id, 'quiz']) }}" method="post" class="cc-cd-res-add-form">
                @csrf
                <input type="text" name="feedback" class="form-control ot-input" placeholder="Feedback (optional)">
                <button type="submit" name="decision" value="{{ $cd_can_approve ? 'approve' : 'send_to_admin' }}" class="btn btn-sm ot-btn-primary">{{ $cd_can_approve ? 'Approve' : 'Send to Admin' }}</button>
                <button type="submit" name="decision" value="request_changes" class="btn btn-sm btn-outline-danger">Request changes</button>
            </form>
        @elseif ($pc->pendingAwaitingAdminOnly('quiz'))
            <p class="cc-cd-empty-sub">Reviewed by a coordinator &mdash; awaiting Admin's approval.</p>
        @else
            <p class="cc-cd-empty-sub">Waiting for review.</p>
        @endif
    </div>
@endif
