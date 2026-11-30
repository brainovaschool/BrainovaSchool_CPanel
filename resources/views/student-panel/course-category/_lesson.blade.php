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
    $sp_chips = [];
    if ($pc->materials->isNotEmpty()) { $sp_chips[] = ['📎', $pc->materials->count(), 'materials']; }
    if ($pc->hasQuiz()) { $sp_chips[] = ['❓', 1, 'quiz']; }
    if ($pc->hasProject()) { $sp_chips[] = ['🏆', 1, 'project']; }
    if ($pc->hasWorksheet()) { $sp_chips[] = ['📝', 1, 'worksheet']; }
    if ($pc->hasAssignment()) { $sp_chips[] = ['📋', 1, 'assignment']; }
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

        @if ($pc->materials->isNotEmpty())
            <details class="cc-cd-sub" data-section="materials" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--resources">Resources</span>
                    <span class="cc-cd-sub-count">{{ $pc->materials->count() }}</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <div class="cc-cd-res-split">
                        <div class="cc-cd-res-list-col">
                            <ul class="cc-cd-res-list">
                                @foreach ($pc->materials as $m)
                                    <li class="cc-cd-res-item">
                                        <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('student-panel-course.material-preview-url', $m->id) }}">
                                            <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : ($m->url ? '🔗' : '📝') }}</span>
                                            <span class="cc-cd-res-name">{{ $m->label }}</span>
                                        </button>
                                        @if (($m->storage_key || $m->url) && $m->allow_download)
                                            <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener">Download</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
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
            @php
                $sp_hasFn = 'has' . ucfirst($sp_type);
                $sp_item  = $sp_row[$sp_type] ?? null;
                $sp_mark  = $sp_item['mark'] ?? null;
                // A CSV-backed quiz (real questions attached - see
                // QuizEngineService) grades itself the moment the
                // student submits it - nothing to paste a link or
                // upload a file for, unlike Project/Worksheet/
                // Assignment (and a plain-link quiz with no CSV,
                // which keeps behaving exactly as before).
                $sp_isCsvQuiz = $sp_type === 'quiz' && $pc->hasQuizQuestions();
            @endphp
            @if ($pc->$sp_hasFn())
                <details class="cc-cd-sub" data-section="{{ $sp_type }}" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--{{ $sp_type }}">{{ $sp_meta['label'] }}</span>
                    <span class="cc-cd-sub-count">1</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <p class="cc-cd-desc cc-cd-desc--sm cc-cd-sub-title">{{ $pc->{$sp_type . '_title'} }}</p>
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
                    @else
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
                    @endif
                </div>
                </details>
            @endif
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
