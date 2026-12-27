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
    $sp_row = $sp_progress['lessonRows'][$pc->id]['items'] ?? [];
    // "Curriculum overview" is a whole-course resource, shown once at the
    // top of the page (see _course-details-block.blade.php), not here - a
    // "Module ... test" belongs after this Module's lessons instead, even
    // when it was actually added to this one (see $sp_isModuleLevelTest,
    // same file) - and a Material that just repeats this lesson's own
    // Worksheet/Assignment/Project/Quiz (see ProgramClass::
    // materialDuplicatesGradableField()) is left out too, since the
    // dedicated section below already covers it. None of these are
    // deleted, only left out of this list.
    $sp_isCurriculumOverview = fn ($label) => trim(strtolower((string) $label)) === 'curriculum overview';
    $sp_isModuleLevelTest = fn ($label) => (bool) preg_match('/^module\s+\d+(\.\d+)*\s+test\b/i', trim((string) $label));
    $sp_visibleMaterials = $pc->materials->reject(fn ($m) => $sp_isCurriculumOverview($m->label) || $sp_isModuleLevelTest($m->label) || $pc->materialDuplicatesGradableField($m));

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
        @if ($sp_visibleMaterials->isNotEmpty() || $sp_quizVisible)
            @php
                // Quiz has no generic file upload of its own, just a link -
                // folded into this same Resources list (as its own line
                // under the materials, not a separate "Quiz" box) rather
                // than duplicating a whole section just for one link.
                $sp_quizIsCsv = $pc->hasQuiz() && $pc->hasQuizQuestions();
                $sp_quizMark  = $sp_row['quiz']['mark'] ?? null;
            @endphp
            <details class="cc-cd-sub" data-section="materials" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--resources">Resources</span>
                    <span class="cc-cd-sub-count">{{ $sp_visibleMaterials->count() }}</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <div class="cc-cd-res-split">
                        <div class="cc-cd-res-list-col">
                            @if ($sp_visibleMaterials->isNotEmpty())
                                <ul class="cc-cd-res-list">
                                    @foreach ($sp_visibleMaterials as $m)
                                        @php
                                            $sp_mGradableMark = $m->isGradable() ? ($sp_row[$m->gradableKey()]['mark'] ?? null) : null;
                                        @endphp
                                        <li class="cc-cd-res-item">
                                            <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('student-panel-course.material-preview-url', $m->id) }}">
                                                <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : ($m->url ? '🔗' : '📝') }}</span>
                                                <span class="cc-cd-res-name">{{ \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($m->label) }}</span>
                                            </button>
                                            @if ($sp_mGradableMark && $sp_mGradableMark->isGraded())
                                                <span class="cc-cd-score">{{ $sp_mGradableMark->marks }}{{ $m->max_marks ? ' / ' . $m->max_marks : '' }}</span>
                                            @elseif ($sp_mGradableMark && $sp_mGradableMark->isSubmitted())
                                                <span class="cc-cd-pending-badge" title="Waiting to be graded">Submitted</span>
                                            @endif
                                            @if (($m->storage_key || $m->url) && $m->allow_download)
                                                <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener">Download</a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($sp_quizVisible)
                                <div class="cc-cd-res-quiz-link">
                                    <a href="{{ $pc->quiz_link_url }}" target="_blank" rel="noopener">❓ Open quiz &rarr;</a>
                                    @if ($sp_quizIsCsv && $sp_quizMark && $sp_quizMark->isGraded())
                                        <span class="cc-cd-score">{{ $sp_quizMark->marks }}{{ $pc->quiz_max_marks ? ' / ' . $pc->quiz_max_marks : '' }}</span>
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

        @foreach ($sp_gradable as $sp_type => $sp_meta)
            @continue($sp_type === 'quiz')
            @include('student-panel.course-category._gradable-section')
        @endforeach

        {{-- Any Resource above a teacher has flipped to is_gradable - see
             ProgramClassMaterial::isGradable()/gradableKey(). --}}
        @foreach ($sp_visibleMaterials as $sp_gm)
            @continue(!$sp_gm->isGradable())
            @include('student-panel.course-category._material-gradable-section', ['m' => $sp_gm])
        @endforeach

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
