{{--
    One lesson's full <details> row - extracted so it can be @include'd both
    grouped under a Unit/Module and for one still rendering flat (no
    program_module_id set yet), same split admin/teacher Course Details uses
    (see class-content/_program-class-lesson.blade.php). @include COPIES the
    caller's variables in rather than sharing them live, so $sp_num must
    already be incremented by the caller for THIS lesson before @include'ing
    this partial - it only ever reads it here, never increments it itself.
    Expects $pc plus the other $sp_* variables the parent block already
    computed (see _course-details-block.blade.php).
--}}
@php
    $sp_readOnly = $sp_readOnly ?? false;
    $sp_previewRouteName = $sp_previewRouteName ?? 'student-panel-course.material-preview-url';
    $sp_row = $sp_progress['lessonRows'][$pc->id]['items'] ?? [];
    // "Curriculum overview" is a whole-course resource, shown once at the
    // top of the page (see _course-details-block.blade.php), not here - a
    // "Module ... test" belongs after this Module's lessons instead, even
    // when it was actually added to this one (see $sp_isModuleLevelTest,
    // same file) - and a Material that just repeats this lesson's own
    // Worksheet/Assignment/Project/Quiz (see ProgramClass::
    // materialDuplicatesGradableField()) is left out too, since the
    // dedicated row for the fixed type below already covers it. None of
    // these are deleted, only left out of this list.
    $sp_isCurriculumOverview = fn ($label) => trim(strtolower((string) $label)) === 'curriculum overview';
    $sp_isModuleLevelTest = fn ($label) => (bool) preg_match('/^module\s+\d+(\.\d+)*\s+test\b/i', trim((string) $label));
    $sp_visibleMaterials = $pc->materials->reject(fn ($m) => $sp_isCurriculumOverview($m->label) || $sp_isModuleLevelTest($m->label) || $pc->materialDuplicatesGradableField($m));

    // One Resources list, same as the admin/teacher Course Details page -
    // a Material a teacher flipped to is_gradable (see ProgramClassMaterial
    // ::isGradable()) AND Project/Worksheet/Assignment (Quiz stays on its
    // own "Open quiz" line below, same as before - it's taken on a
    // dedicated page, not submitted as a link/file here) all become rows
    // in the SAME list, each carrying its own submit-work icon, instead of
    // a separate box per gradable item underneath.
    $sp_resourceRows = [];
    foreach ($sp_visibleMaterials as $sp_m) {
        $sp_mMark = $sp_m->isGradable() ? ($sp_row[$sp_m->gradableKey()]['mark'] ?? null) : null;
        $sp_resourceRows[] = [
            'icon'            => $sp_m->storage_key ? '📄' : ($sp_m->url ? '🔗' : '📝'),
            'name'            => \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($sp_m->label),
            'preview_url'     => route($sp_previewRouteName, $sp_m->id),
            'download_url'    => (!$sp_readOnly && ($sp_m->storage_key || $sp_m->url) && $sp_m->allow_download) ? $sp_m->downloadUrl() : null,
            'gradable'        => $sp_m->isGradable(),
            'mark'            => $sp_mMark,
            'max_marks'       => $sp_m->max_marks,
            'assessment_type' => $sp_m->isGradable() ? $sp_m->gradableKey() : null,
            'multi'           => true,
        ];
    }
    foreach (['project' => '🏆', 'worksheet' => '📝', 'assignment' => '📋'] as $sp_type => $sp_icon) {
        $sp_hasFn = 'has' . ucfirst($sp_type);
        if (!$pc->$sp_hasFn() || !$pc->isGradableVisible($sp_type)) {
            continue;
        }
        $sp_eMark = $sp_row[$sp_type]['mark'] ?? null;
        $sp_resourceRows[] = [
            'icon'            => $sp_icon,
            'name'            => \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($pc->{$sp_type . '_title'}),
            'preview_url'     => null,
            'download_url'    => $sp_readOnly ? null : ($pc->hasFile($sp_type) ? $pc->fileDownloadUrl($sp_type) : $pc->{$sp_type . '_link_url'}),
            'gradable'        => true,
            'mark'            => $sp_eMark,
            'max_marks'       => $pc->{$sp_type . '_max_marks'},
            'assessment_type' => $sp_type,
            'multi'           => false,
        ];
    }

    $sp_chips = [];
    if ($sp_visibleMaterials->isNotEmpty()) { $sp_chips[] = ['📎', $sp_visibleMaterials->count(), 'materials']; }
    if ($pc->hasQuiz() && $pc->isGradableVisible('quiz')) { $sp_chips[] = ['❓', 1, 'quiz']; }
    if ($pc->hasProject() && $pc->isGradableVisible('project')) { $sp_chips[] = ['🏆', 1, 'project']; }
    if ($pc->hasWorksheet() && $pc->isGradableVisible('worksheet')) { $sp_chips[] = ['📝', 1, 'worksheet']; }
    if ($pc->hasAssignment() && $pc->isGradableVisible('assignment')) { $sp_chips[] = ['📋', 1, 'assignment']; }
    if ($pc->activities->isNotEmpty()) { $sp_chips[] = ['✏️', $pc->activities->count(), 'activities']; }
    if ($pc->outcomes->isNotEmpty()) { $sp_chips[] = ['🎯', $pc->outcomes->count(), 'outcomes']; }
@endphp
<details class="cc-cd-lesson" {{ $sp_num === 1 ? 'open' : '' }}>
    <summary class="cc-cd-lesson-summary">
        <span class="cc-cd-lesson-num">{{ $sp_num }}</span>
        <span class="cc-cd-lesson-title">
            {{ $pc->title }}
            @if ($sp_chips)
                <span class="cc-cd-chip-row">
                    @foreach ($sp_chips as [$icon, $count, $target])
                        <span class="cc-cd-chip" data-target="{{ $target }}" title="Show just this">{{ $icon }}@if($count > 1) {{ $count }}@endif</span>
                    @endforeach
                </span>
            @endif
        </span>
        <span class="cc-cd-lesson-chev">&#9662;</span>
    </summary>
    <div class="cc-cd-lesson-body">
        @if ($pc->description)
            <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->description }}</p>
        @endif
        @if ($pc->video_url)
            <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $pc->video_url }}" target="_blank" rel="noopener">Watch recap video &rarr;</a></p>
        @endif

        @php
            $sp_quizVisible = $pc->hasQuiz() && $pc->isGradableVisible('quiz');
        @endphp
        @if ($sp_resourceRows || $sp_quizVisible)
            @php
                // Quiz has no generic file upload of its own, just a link -
                // folded into this same Resources list (as its own line
                // under everything else, not a separate "Quiz" box) rather
                // than duplicating a whole section just for one link.
                $sp_quizIsCsv = $pc->hasQuiz() && $pc->hasQuizQuestions();
                $sp_quizMark  = $sp_row['quiz']['mark'] ?? null;
            @endphp
            <details class="cc-cd-sub" data-section="materials" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--resources">Resources</span>
                    <span class="cc-cd-sub-count">{{ count($sp_resourceRows) }}</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <div class="cc-cd-res-split">
                        <div class="cc-cd-res-list-col">
                            @if ($sp_resourceRows)
                                <ul class="cc-cd-res-list">
                                    @foreach ($sp_resourceRows as $sp_r)
                                        <li class="cc-cd-res-item-wrap">
                                            <div class="cc-cd-res-item">
                                                @if ($sp_r['preview_url'])
                                                    <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ $sp_r['preview_url'] }}">
                                                        <span class="cc-cd-ico">{{ $sp_r['icon'] }}</span>
                                                        <span class="cc-cd-res-name">{{ $sp_r['name'] }}</span>
                                                    </button>
                                                @else
                                                    <span class="cc-cd-res-btn" style="cursor:default;">
                                                        <span class="cc-cd-ico">{{ $sp_r['icon'] }}</span>
                                                        <span class="cc-cd-res-name">{{ $sp_r['name'] }}</span>
                                                    </span>
                                                @endif
                                                @if ($sp_r['mark'] && $sp_r['mark']->isGraded())
                                                    <span class="cc-cd-score">{{ $sp_r['mark']->marks }}{{ $sp_r['max_marks'] ? ' / ' . $sp_r['max_marks'] : '' }}</span>
                                                @elseif ($sp_r['gradable'])
                                                    <span class="cc-cd-score cc-cd-score--pending">&mdash;{{ $sp_r['max_marks'] ? ' / ' . $sp_r['max_marks'] : '' }}</span>
                                                @endif
                                                @if ($sp_r['mark'] && $sp_r['mark']->isSubmitted() && !$sp_r['mark']->isGraded())
                                                    <span class="cc-cd-pending-badge" title="Waiting to be graded">Submitted</span>
                                                @endif
                                                @if ($sp_r['mark'] && $sp_r['mark']->isSubmitted())
                                                    @foreach ($sp_r['mark']->submissionEntries() as $sp_i => $sp_entry)
                                                        <a href="{{ $sp_r['mark']->submissionFileUrl($sp_i) }}" target="_blank" rel="noopener" class="cc-cd-view-link"><i class="fa-solid fa-link"></i> View</a>
                                                    @endforeach
                                                @endif
                                                @if ($sp_r['download_url'])
                                                    <a class="cc-cd-download-btn" href="{{ $sp_r['download_url'] }}" target="_blank" rel="noopener">Download</a>
                                                @endif
                                                @if ($sp_r['gradable'] && (!$sp_r['mark'] || !$sp_r['mark']->isGraded()) && !$sp_readOnly)
                                                    <details class="cc-cd-upload-details">
                                                        <summary class="cc-cd-upload-summary" title="{{ $sp_r['mark'] && $sp_r['mark']->isSubmitted() ? 'Replace your submission' : 'Submit your work' }}"><i class="fa-solid fa-circle-up"></i></summary>
                                                        <form action="{{ route('student-panel-course.submit') }}" method="post" enctype="multipart/form-data" class="cc-cd-submit-form">
                                                            @csrf
                                                            <input type="hidden" name="program_class_id" value="{{ $pc->id }}">
                                                            <input type="hidden" name="assessment_type" value="{{ $sp_r['assessment_type'] }}">
                                                            <input type="hidden" name="category" value="{{ $data['categorySlug'] }}">
                                                            <input type="hidden" name="program_id" value="{{ $sp_selected->id }}">
                                                            <p class="cc-cd-submit-label">
                                                                @if ($sp_r['mark'] && $sp_r['mark']->isSubmitted())
                                                                    Submitted the wrong thing? Paste a new link, or upload {{ $sp_r['multi'] ? 'new photos/files' : 'a new photo/file' }} to replace it:
                                                                @else
                                                                    Submit your work &mdash; paste a link, or upload {{ $sp_r['multi'] ? 'one or more photos/files' : 'a photo/file' }}:
                                                                @endif
                                                            </p>
                                                            <div class="cc-cd-submit-row">
                                                                <input type="text" name="link_url" class="form-control form-control-sm" placeholder="Paste a link to your work" value="{{ $sp_r['multi'] ? '' : ($sp_r['mark']->submission_link_url ?? '') }}">
                                                                <span class="cc-cd-submit-or">or</span>
                                                                <div class="ot_fileUploader left-side mb-0">
                                                                    <input class="form-control form-control-sm" type="text" value="{{ $sp_r['multi'] ? '' : ($sp_r['mark']->submission_original_filename ?? '') }}" placeholder="No file chosen" readonly>
                                                                    <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
                                                                    @if ($sp_r['multi'])
                                                                        <input type="file" class="d-none" name="files[]" multiple accept="image/*,.pdf,.doc,.docx">
                                                                    @else
                                                                        <input type="file" class="d-none" name="file" accept="image/*,.pdf,.doc,.docx">
                                                                    @endif
                                                                </div>
                                                            </div>
                                                            <textarea name="note" class="form-control form-control-sm mt-2" rows="2" placeholder="Anything you want to tell your teacher? (optional)">{{ $sp_r['mark']->submission_note ?? '' }}</textarea>
                                                            <button type="submit" class="btn btn-sm ot-btn-primary mt-2">{{ $sp_r['mark'] && $sp_r['mark']->isSubmitted() ? 'Replace submission' : 'Submit' }}</button>
                                                        </form>
                                                    </details>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($sp_quizVisible)
                                <div class="cc-cd-res-quiz-link">
                                    <a href="{{ $pc->quiz_link_url }}" target="_blank" rel="noopener">❓ Open quiz &rarr;</a>
                                    @if ($sp_quizIsCsv)
                                        @if ($sp_quizMark && $sp_quizMark->isGraded())
                                            <span class="cc-cd-score">{{ $sp_quizMark->marks }}{{ $pc->quiz_max_marks ? ' / ' . $pc->quiz_max_marks : '' }}</span>
                                        @else
                                            <span class="cc-cd-score cc-cd-score--pending">&mdash;{{ $pc->quiz_max_marks ? ' / ' . $pc->quiz_max_marks : '' }}</span>
                                        @endif
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="cc-cd-res-preview-col">
                            <div class="cc-cd-preview-panel cc-cd-preview-panel--empty">
                                <p class="cc-cd-preview-msg">Select a resource on the left to preview it here.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </details>
        @endif

        @if ($pc->activities->isNotEmpty())
            <details class="cc-cd-sub" data-section="activities" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--activities">Activities</span>
                    <span class="cc-cd-sub-count">{{ $pc->activities->count() }}</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <ul class="cc-cd-out-list">
                        @foreach ($pc->activities as $a)
                            <li>
                                <strong>{{ $a->title }}.</strong> {{ $a->description }}
                                <div class="cc-cd-activity-links">
                                    @if ($a->storage_key || $a->link_url)
                                        <a href="{{ $a->downloadUrl() }}" target="_blank" rel="noopener">Open &rarr;</a>
                                    @endif
                                    @if ($a->video_url)
                                        <a href="{{ $a->video_url }}" target="_blank" rel="noopener">Watch video &rarr;</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </details>
        @endif

        @if ($pc->outcomes->isNotEmpty())
            <details class="cc-cd-sub" data-section="outcomes" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--outcomes">Learning outcomes</span>
                    <span class="cc-cd-sub-count">{{ $pc->outcomes->count() }}</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <ul class="cc-cd-out-list">
                        @foreach ($pc->outcomes as $o)
                            <li>{{ $o->outcome_text }}</li>
                        @endforeach
                    </ul>
                </div>
            </details>
        @endif
    </div>
</details>
