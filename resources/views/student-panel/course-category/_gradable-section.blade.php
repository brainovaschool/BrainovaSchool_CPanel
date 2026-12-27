{{--
    One gradable item's section (Quiz/Project/Worksheet/Assignment) -
    extracted out of _lesson.blade.php's own loop over $sp_gradable so the
    Quiz one can be @include'd on its own, ahead of Resources, instead of
    always falling wherever its turn in that loop lands (see _lesson.blade.php
    for both call sites). Expects $pc, $sp_type, $sp_meta, plus the other
    $sp_* variables the parent lesson partial already has in scope
    ($sp_row, $sp_selected, $data).
--}}
@php
    $sp_hasFn = 'has' . ucfirst($sp_type);
    $sp_item  = $sp_row[$sp_type] ?? null;
    $sp_mark  = $sp_item['mark'] ?? null;
    // A CSV-backed quiz (real questions attached - see QuizEngineService)
    // grades itself the moment the student submits it - nothing to paste
    // a link or upload a file for, unlike Project/Worksheet/Assignment
    // (and a plain-link quiz with no CSV, which keeps behaving exactly as
    // before).
    $sp_isCsvQuiz = $sp_type === 'quiz' && $pc->hasQuizQuestions();
@endphp
@if ($pc->$sp_hasFn() && $pc->isGradableVisible($sp_type))
    <details class="cc-cd-sub" data-section="{{ $sp_type }}" open>
    <summary>
        <span class="cc-cd-section-pill cc-cd-section-pill--{{ $sp_type }}">{{ $sp_meta['label'] }}</span>
        <span class="cc-cd-sub-count">1</span>
        <span class="cc-cd-sub-chev">&#9662;</span>
    </summary>
    <div class="cc-cd-sub-body">
        <p class="cc-cd-desc cc-cd-desc--sm cc-cd-sub-title">{{ \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($pc->{$sp_type . '_title'}) }}</p>
        @if ($pc->{$sp_type . '_description'})
            <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->{$sp_type . '_description'} }}</p>
        @endif
        @if ($sp_isCsvQuiz)
            {{-- quiz_link_url already points at the real take-quiz page here -
                 a generic uploaded file never takes over this specific link. --}}
            <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $pc->quiz_link_url }}" target="_blank" rel="noopener">{{ $sp_meta['open_label'] }} &rarr;</a></p>
        @elseif ($pc->hasFile($sp_type))
            {{-- Same "file wins over a plain link" rule Materials already uses. --}}
            <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $pc->fileDownloadUrl($sp_type) }}" target="_blank" rel="noopener">{{ $sp_meta['open_label'] }} &rarr;</a></p>
        @elseif ($pc->{$sp_type . '_link_url'})
            <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $pc->{$sp_type . '_link_url'} }}" target="_blank" rel="noopener">{{ $sp_meta['open_label'] }} &rarr;</a></p>
        @endif

        @if ($sp_isCsvQuiz)
            @if ($sp_mark && $sp_mark->isGraded())
                <p class="cc-cd-score">Your score: <strong>{{ $sp_mark->marks }}{{ $pc->quiz_max_marks ? ' / ' . $pc->quiz_max_marks : '' }}</strong></p>
            @else
                <p class="cc-cd-desc cc-cd-desc--sm text-secondary">Click "{{ $sp_meta['open_label'] }}" above to take it — your score appears here once you submit.</p>
            @endif
        @elseif ($sp_mark && $sp_mark->isGraded())
            <p class="cc-cd-score">Your score: <strong>{{ $sp_mark->marks }}{{ $pc->{$sp_type . '_max_marks'} ? ' / ' . $pc->{$sp_type . '_max_marks'} : '' }}</strong></p>
        @elseif ($sp_mark && $sp_mark->isSubmitted())
            <p class="cc-cd-score">
                <i class="fa-solid fa-circle-check" style="color:#16a34a;"></i> Submitted {{ $sp_mark->submitted_at->diffForHumans() }} &mdash; waiting to be graded.
                <a href="{{ $sp_mark->downloadUrl() }}" target="_blank" rel="noopener">View what you submitted &rarr;</a>
            </p>
            <details class="cc-cd-upload-details">
                <summary class="cc-cd-upload-summary" title="Replace your submission"><i class="fa-solid fa-circle-up"></i></summary>
                <form action="{{ route('student-panel-course.submit') }}" method="post" enctype="multipart/form-data" class="cc-cd-submit-form">
                    @csrf
                    <input type="hidden" name="program_class_id" value="{{ $pc->id }}">
                    <input type="hidden" name="assessment_type" value="{{ $sp_type }}">
                    <input type="hidden" name="category" value="{{ $data['categorySlug'] }}">
                    <input type="hidden" name="program_id" value="{{ $sp_selected->id }}">
                    <p class="cc-cd-submit-label">Submitted the wrong thing? Paste a new link, or upload a new photo/file to replace it:</p>
                    <div class="cc-cd-submit-row">
                        <input type="text" name="link_url" class="form-control form-control-sm" placeholder="Paste a link to your work" value="{{ $sp_mark->submission_link_url }}">
                        <span class="cc-cd-submit-or">or</span>
                        <div class="ot_fileUploader left-side mb-0">
                            <input class="form-control form-control-sm" type="text" value="{{ $sp_mark->submission_original_filename }}" placeholder="No file chosen" readonly>
                            <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
                            <input type="file" class="d-none" name="file" accept="image/*,.pdf,.doc,.docx">
                        </div>
                    </div>
                    <textarea name="note" class="form-control form-control-sm mt-2" rows="2" placeholder="Anything you want to tell your teacher? (optional)">{{ $sp_mark->submission_note }}</textarea>
                    <button type="submit" class="btn btn-sm ot-btn-primary mt-2">Replace submission</button>
                </form>
            </details>
        @else
            <details class="cc-cd-upload-details">
                <summary class="cc-cd-upload-summary" title="Submit your work"><i class="fa-solid fa-circle-up"></i></summary>
                <form action="{{ route('student-panel-course.submit') }}" method="post" enctype="multipart/form-data" class="cc-cd-submit-form">
                    @csrf
                    <input type="hidden" name="program_class_id" value="{{ $pc->id }}">
                    <input type="hidden" name="assessment_type" value="{{ $sp_type }}">
                    <input type="hidden" name="category" value="{{ $data['categorySlug'] }}">
                    <input type="hidden" name="program_id" value="{{ $sp_selected->id }}">
                    <p class="cc-cd-submit-label">Submit your work &mdash; paste a link, or upload a photo/file:</p>
                    <div class="cc-cd-submit-row">
                        <input type="text" name="link_url" class="form-control form-control-sm" placeholder="Paste a link to your work">
                        <span class="cc-cd-submit-or">or</span>
                        <div class="ot_fileUploader left-side mb-0">
                            <input class="form-control form-control-sm" type="text" value="" placeholder="No file chosen" readonly>
                            <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
                            <input type="file" class="d-none" name="file" accept="image/*,.pdf,.doc,.docx">
                        </div>
                    </div>
                    <textarea name="note" class="form-control form-control-sm mt-2" rows="2" placeholder="Anything you want to tell your teacher? (optional)"></textarea>
                    <button type="submit" class="btn btn-sm ot-btn-primary mt-2">Submit</button>
                </form>
            </details>
        @endif
    </div>
    </details>
@endif
