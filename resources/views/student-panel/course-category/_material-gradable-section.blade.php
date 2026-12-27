{{--
    One gradable Resource's submission box - the same submit/replace/
    graded-score pattern as _gradable-section.blade.php (Quiz/Project/
    Worksheet/Assignment), just for a Material a teacher has flipped to
    is_gradable (see ProgramClassMaterial::isGradable()) instead of one of
    those 4 fixed slots - a teacher can grade Classwork, Homework, or
    anything else they've uploaded, not just those 4. Expects $pc, $m (a
    gradable ProgramClassMaterial belonging to $pc), plus the other $sp_*
    variables the parent lesson partial already has in scope ($sp_row,
    $sp_selected, $data). Unlike the 4 fixed types, a student can attach
    SEVERAL files (or a link) in one submission here - see
    ProgramClassMarkRepository::submitForStudent().
--}}
@php
    $sp_mKey  = $m->gradableKey();
    $sp_mItem = $sp_row[$sp_mKey] ?? null;
    $sp_mMark = $sp_mItem['mark'] ?? null;
@endphp
<details class="cc-cd-sub" data-section="gradable-{{ $m->id }}" open>
    <summary>
        <span class="cc-cd-section-pill cc-cd-section-pill--resources">{{ \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($m->label) }}</span>
        <span class="cc-cd-sub-chev">&#9662;</span>
    </summary>
    <div class="cc-cd-sub-body">
        @if ($sp_mMark && $sp_mMark->isGraded())
            <p class="cc-cd-score">Your score: <strong>{{ $sp_mMark->marks }}{{ $m->max_marks ? ' / ' . $m->max_marks : '' }}</strong></p>
        @endif

        @if ($sp_mMark && $sp_mMark->isSubmitted())
            <p class="cc-cd-desc cc-cd-desc--sm">
                <i class="fa-solid fa-circle-check" style="color:#16a34a;"></i> Submitted {{ $sp_mMark->submitted_at->diffForHumans() }}
                @if (!$sp_mMark->isGraded()) &mdash; waiting to be graded. @endif
            </p>
            <p class="cc-cd-desc cc-cd-desc--sm">
                @foreach ($sp_mMark->submissionEntries() as $sp_i => $sp_entry)
                    <a href="{{ $sp_mMark->submissionFileUrl($sp_i) }}" target="_blank" rel="noopener" class="d-inline-block me-2">
                        <i class="fa-solid fa-paperclip"></i> {{ $sp_entry['original_filename'] ?? ($sp_entry['link_url'] ?? 'View') }}
                    </a>
                @endforeach
            </p>
        @endif

        @if (!$sp_mMark || !$sp_mMark->isGraded())
            <details class="cc-cd-upload-details">
                <summary class="cc-cd-upload-summary" title="{{ $sp_mMark && $sp_mMark->isSubmitted() ? 'Replace your submission' : 'Submit your work' }}"><i class="fa-solid fa-circle-up"></i></summary>
                <form action="{{ route('student-panel-course.submit') }}" method="post" enctype="multipart/form-data" class="cc-cd-submit-form">
                    @csrf
                    <input type="hidden" name="program_class_id" value="{{ $pc->id }}">
                    <input type="hidden" name="assessment_type" value="{{ $sp_mKey }}">
                    <input type="hidden" name="category" value="{{ $data['categorySlug'] }}">
                    <input type="hidden" name="program_id" value="{{ $sp_selected->id }}">
                    <p class="cc-cd-submit-label">
                        @if ($sp_mMark && $sp_mMark->isSubmitted())
                            Submitted the wrong thing? Paste a new link, or upload new photos/files to replace it (replaces everything above):
                        @else
                            Submit your work &mdash; paste a link, or upload one or more photos/files:
                        @endif
                    </p>
                    <div class="cc-cd-submit-row">
                        <input type="text" name="link_url" class="form-control form-control-sm" placeholder="Paste a link to your work">
                        <span class="cc-cd-submit-or">or</span>
                        <div class="ot_fileUploader left-side mb-0">
                            <input class="form-control form-control-sm" type="text" value="" placeholder="No file chosen" readonly>
                            <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
                            <input type="file" class="d-none" name="files[]" multiple accept="image/*,.pdf,.doc,.docx">
                        </div>
                    </div>
                    <textarea name="note" class="form-control form-control-sm mt-2" rows="2" placeholder="Anything you want to tell your teacher? (optional)">{{ $sp_mMark->submission_note ?? '' }}</textarea>
                    <button type="submit" class="btn btn-sm ot-btn-primary mt-2">{{ $sp_mMark && $sp_mMark->isSubmitted() ? 'Replace submission' : 'Submit' }}</button>
                </form>
            </details>
        @endif
    </div>
</details>
