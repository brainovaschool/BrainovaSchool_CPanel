{{--
    Student-facing Course Details - same visual language as the admin/
    teacher/coordinator version (resources/views/class-content/
    _course-details-block.blade.php, reuses its .cc-cd-* class names) but
    deliberately a SEPARATE template: only Approved lessons ever reach
    here (scoped at the query level in CourseCategoryRepository), there's
    no review workflow or manage/delete actions, and each gradable item
    additionally shows this student's own submission form / status.

    Expects: $data['courseOptions'] (this student's enrolled Programs in
    this category), $data['selectedProgram'] (Program, with teachers +
    Approved programClasses.materials/activities/outcomes eager loaded),
    $data['progress'] (from ProgramClassMarkRepository::progressForStudent()).
--}}
@php
    $sp_options  = $data['courseOptions'] ?? collect();
    $sp_selected = $data['selectedProgram'] ?? null;
    $sp_progress = $data['progress'] ?? null;
    $sp_gradable = [
        'quiz'       => ['label' => 'Quiz',       'open_label' => 'Open quiz'],
        'project'    => ['label' => 'Project',    'open_label' => 'Open project'],
        'worksheet'  => ['label' => 'Worksheet',  'open_label' => 'Open worksheet'],
        'assignment' => ['label' => 'Assignment', 'open_label' => 'Open assignment'],
    ];
@endphp

<div class="cc-cd">
    <div class="cc-cd-card">
        <p class="cc-cd-label">Course</p>
        @if ($sp_options->isEmpty())
            <p class="text-secondary mb-0" style="font-size: 15px;">You're not enrolled in any course in this category yet.</p>
        @else
            <form method="GET" class="cc-cd-select-form">
                <select name="program" class="cc-cd-select" onchange="this.form.submit()">
                    @foreach ($sp_options as $opt)
                        <option value="{{ $opt->id }}" {{ $sp_selected && (int) $sp_selected->id === (int) $opt->id ? 'selected' : '' }}>{{ $opt->title }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if ($sp_selected)
        <div class="cc-cd-card">
            <div class="cc-cd-meta-grid">
                @if ($sp_selected->age_range)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Ages</p><p class="cc-cd-meta-value">{{ $sp_selected->age_range }}</p></div>
                @endif
                @if ($sp_selected->skill_level_text)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Skill level</p><p class="cc-cd-meta-value">{{ $sp_selected->skill_level_text }}</p></div>
                @endif
                @if ($sp_selected->duration)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Duration</p><p class="cc-cd-meta-value">{{ $sp_selected->duration }}</p></div>
                @endif
                @if ($sp_selected->start_date)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Starts</p><p class="cc-cd-meta-value">{{ $sp_selected->start_date->format('d M Y') }}</p></div>
                @endif
                @if ($sp_selected->end_date)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Ends</p><p class="cc-cd-meta-value">{{ $sp_selected->end_date->format('d M Y') }}</p></div>
                @endif
                @if ($sp_selected->class_days)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Days</p><p class="cc-cd-meta-value">{{ $sp_selected->class_days }}</p></div>
                @endif
                @if ($sp_selected->class_time)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Time</p><p class="cc-cd-meta-value">{{ $sp_selected->class_time }}</p></div>
                @endif
                @if ($sp_selected->lessons)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Classes</p><p class="cc-cd-meta-value">{{ $sp_selected->lessons }}</p></div>
                @endif
                @if ($sp_selected->classes_per_week)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Classes per week</p><p class="cc-cd-meta-value">{{ $sp_selected->classes_per_week }}/week</p></div>
                @endif
                @if ($sp_selected->teachers->isNotEmpty())
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Instructor</p><p class="cc-cd-meta-value">{{ $sp_selected->teachers->map(fn ($t) => trim($t->first_name . ' ' . $t->last_name))->join(', ') }}</p></div>
                @endif
            </div>
        </div>

        <div class="cc-cd-card">
            <div class="cc-cd-head-row">
                <p class="cc-cd-label mb-0">Lessons in this course</p>
            </div>

            @php $sp_num = 0; @endphp

            @forelse ($sp_selected->programClasses as $pc)
                @php
                    $sp_num++;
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
            @empty
                <div class="cc-cd-empty">
                    <p class="mb-0">No lessons published for <strong>{{ $sp_selected->title }}</strong> yet.</p>
                </div>
            @endforelse
        </div>
    @endif
</div>

@once
    @push('css')
    <style>
        .cc-cd-card {
            background: #ffffff;
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-radius: 20px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1rem;
        }
        .cc-cd-card:last-child { margin-bottom: 0; }
        .cc-cd-label { font-size: 0.85rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.6rem; }
        .cc-cd-select {
            appearance: none;
            -webkit-appearance: none;
            width: 100%;
            max-width: 420px;
            font: inherit;
            font-size: 1.12rem;
            font-weight: 600;
            color: #0f172a;
            background: #f8f9fb url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' stroke='%235e17eb' stroke-width='2' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat right 1rem center;
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-radius: 12px;
            padding: 0.7rem 2.5rem 0.7rem 1rem;
            cursor: pointer;
        }
        .cc-cd-select:focus { outline: none; border-color: #5e17eb; box-shadow: 0 0 0 3px rgba(94, 23, 235, .12); }
        .cc-cd-meta-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 1rem 1.25rem; }
        .cc-cd-meta-label { font-size: 0.85rem; color: #8b93a3; margin: 0 0 0.15rem; }
        .cc-cd-meta-value { font-size: 1.12rem; font-weight: 700; color: #0f172a; margin: 0; }
        .cc-cd-desc { font-size: 1.06rem; color: #475569; line-height: 1.6; margin: 0 0 0.75rem; }
        .cc-cd-desc--sm { font-size: 1rem; margin: 0.6rem 0; }
        .cc-cd-desc:last-child { margin-bottom: 0; }
        .cc-cd-head-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 0.9rem; }
        .cc-cd-empty { border: 1.5px dashed var(--ot-border-basic-table, #e4e7ec); border-radius: 14px; padding: 1.2rem 1.4rem; }
        .cc-cd-lesson {
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-left: 4px solid #cbd5e1;
            border-radius: 14px; margin-bottom: 0.65rem; overflow: hidden;
            transition: box-shadow .15s ease, border-color .15s ease;
        }
        .cc-cd-lesson:hover { box-shadow: 0 6px 18px rgba(15, 23, 42, .06); }
        .cc-cd-lesson:last-child { margin-bottom: 0; }
        .cc-cd-lesson-summary { display: flex; align-items: center; gap: 0.75rem; padding: 0.8rem 1rem; cursor: pointer; list-style: none; font-size: 1.06rem; font-weight: 600; color: #0f172a; }
        .cc-cd-lesson-summary::-webkit-details-marker { display: none; }
        .cc-cd-lesson-num {
            width: 26px; height: 26px; border-radius: 50%;
            background: #ece4fd; color: #5e17eb;
            font-size: 0.9rem; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .cc-cd-lesson-title { flex: 1; min-width: 0; display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem; }
        .cc-cd-chip-row { display: inline-flex; gap: 0.3rem; }
        .cc-cd-chip { font-size: 0.85rem; background: #f1f5f9; color: #475569; border-radius: 999px; padding: 0.08rem 0.4rem; font-weight: 600; }
        .cc-cd-lesson-chev { color: #8b93a3; transition: transform .15s ease; flex-shrink: 0; }
        details[open] .cc-cd-lesson-chev { transform: rotate(180deg); }
        .cc-cd-lesson-body { padding: 0 1rem 1rem 3.25rem; border-top: 1px solid var(--ot-border-basic-table, #e4e7ec); }
        {{-- Each content section is its own collapsible white card (like a
             dashboard "Today's Goals" tile) - a side arrow to expand/
             collapse, only the heading pill showing while collapsed. --}}
        .cc-cd-sub {
            margin-top: 0.9rem;
            background: #fff;
            border: 1px solid #eef0f3;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(16,24,40,.04), 0 1px 3px rgba(16,24,40,.06);
            overflow: hidden;
        }
        .cc-cd-sub > summary {
            display: flex; align-items: center; gap: 0.6rem;
            padding: 0.85rem 1.1rem;
            cursor: pointer; list-style: none;
        }
        .cc-cd-sub > summary::-webkit-details-marker { display: none; }
        .cc-cd-sub > summary .cc-cd-section-pill { margin-bottom: 0; }
        .cc-cd-sub-count {
            font-size: 0.78rem; font-weight: 700; color: #8b93a3;
            background: #f1f3f6; border-radius: 999px; padding: 0.1rem 0.5rem;
        }
        .cc-cd-sub-chev { margin-left: auto; color: #8b93a3; transition: transform .15s ease; flex-shrink: 0; }
        .cc-cd-sub[open] > summary .cc-cd-sub-chev { transform: rotate(180deg); }
        .cc-cd-sub-body { padding: 0 1.1rem 1.05rem; border-top: 1px solid #f1f3f6; padding-top: .85rem; }
        .cc-cd-section-pill {
            display: inline-block;
            font-size: 0.73rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;
            padding: 0.2rem 0.55rem; border-radius: 999px; margin-bottom: 0.55rem;
        }
        .cc-cd-section-pill--resources { background: #ccfbf1; color: #0f766e; }
        .cc-cd-section-pill--activities { background: #ede9fe; color: #5b21b6; }
        .cc-cd-section-pill--outcomes { background: #e0e7ff; color: #4338ca; }
        .cc-cd-section-pill--quiz { background: #dbeafe; color: #1d4ed8; }
        .cc-cd-section-pill--project { background: #fce7f3; color: #9d174d; }
        .cc-cd-section-pill--worksheet { background: #ccfbf1; color: #0d9488; }
        .cc-cd-section-pill--assignment { background: #dbeafe; color: #2563eb; }
        .cc-cd-sub-title { display: block; font-weight: 700; color: #0f172a; }
        .cc-cd-res-list, .cc-cd-out-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.4rem; }
        .cc-cd-out-list { list-style: disc; padding-left: 1.1rem; }
        .cc-cd-res-list li { display: flex; align-items: center; gap: 0.5rem; font-size: 1rem; }
        .cc-cd-out-list li { font-size: 1rem; color: #475569; line-height: 1.5; }
        .cc-cd-ico { flex-shrink: 0; }
        .cc-cd-desc a, .cc-cd-res-list a, .cc-cd-out-list a, .cc-cd-activity-links a {
            color: #0097b2; font-weight: 700; text-decoration: none;
        }
        .cc-cd-desc a:hover, .cc-cd-res-list a:hover, .cc-cd-out-list a:hover, .cc-cd-activity-links a:hover {
            text-decoration: underline;
        }
        .cc-cd-activity-links { display: flex; gap: 1rem; margin-top: 0.25rem; }
        .cc-cd-score { font-size: 1rem; font-weight: 700; color: #0f172a; margin: 0.5rem 0 0; }
        .cc-cd-submit-form { margin-top: 0.5rem; background: #f8f9fb; border: 1px dashed var(--ot-border-basic-table, #e4e7ec); border-radius: 10px; padding: 0.75rem; }
        .cc-cd-submit-label { font-size: 0.92rem; font-weight: 600; color: #475569; margin: 0 0 0.5rem; }
        .cc-cd-submit-row { display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center; }
        .cc-cd-submit-row input[type="text"] { flex: 1 1 220px; min-width: 180px; }
        .cc-cd-submit-row input[type="file"] { flex: 1 1 220px; min-width: 180px; }
        .cc-cd-submit-or { font-size: 0.92rem; color: #94a3b8; font-weight: 600; }
        {{-- Resources split pane: a column of resource buttons on the left,
             one shared preview window on the right - same layout as the
             admin/teacher Course Details page's own Resources panel. --}}
        .cc-cd-res-split { display: flex; align-items: stretch; gap: 1rem; flex-wrap: wrap; }
        .cc-cd-res-list-col, .cc-cd-res-preview-col {
            border: 1px solid #e2e8f0; border-radius: 10px;
            background: #f8fafc; padding: 0.6rem;
        }
        .cc-cd-res-list-col { flex: 0 1 260px; min-width: 200px; }
        .cc-cd-res-preview-col { flex: 1 1 480px; min-width: 280px; display: flex; }
        .cc-cd-res-item { display: flex; align-items: center; gap: 0.4rem; }
        .cc-cd-res-btn {
            flex: 1 1 auto; display: flex; align-items: center; gap: 0.5rem;
            min-width: 0; cursor: pointer; text-align: left;
            border: 1px solid transparent; background: transparent;
            color: #0f172a; font-weight: 700; font-size: 0.95rem;
            padding: 0.4rem 0.6rem; border-radius: 8px;
            transition: background .15s ease, border-color .15s ease;
        }
        .cc-cd-res-btn .cc-cd-res-name { overflow-wrap: anywhere; }
        .cc-cd-res-btn:hover { background: var(--bn-primary-tint-1, #eff6ff); }
        .cc-cd-res-btn[aria-pressed="true"] {
            background: var(--bn-primary-tint-2, #dbeafe);
            border-color: var(--bn-primary-tint-border, #bfdbfe);
        }
        .cc-cd-download-btn { flex-shrink: 0; font-weight: 700; font-size: 0.82rem; color: #0097b2; text-decoration: none; }
        .cc-cd-download-btn:hover { text-decoration: underline; }
        .cc-cd-preview-panel {
            width: 100%; min-height: 320px; border-radius: 8px; overflow: hidden;
            background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
        .cc-cd-preview-panel iframe { width: 100%; flex: 1 1 auto; min-height: 320px; border: 0; display: block; }
        .cc-cd-preview-panel img { max-width: 100%; max-height: 100%; display: block; margin: auto; }
        .cc-cd-preview-panel video { max-width: 100%; max-height: 100%; display: block; margin: auto; }
        .cc-cd-preview-panel .cc-cd-preview-msg,
        .cc-cd-preview-panel .cc-cd-preview-loading { padding: 0.9rem 1rem; font-size: 0.9rem; color: #64748b; margin: 0; text-align: center; }
        .cc-cd-preview-panel .cc-cd-preview-desc {
            width: 100%; padding: 0.75rem 1rem; margin: 0; font-size: 0.88rem; color: #334155;
            background: #f8fafc; border-bottom: 1px solid #e2e8f0; white-space: pre-line;
        }
        .cc-cd-preview-open-link {
            display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700;
            color: #fff; background: #0097b2; padding: 0.6rem 1.2rem; border-radius: 8px; text-decoration: none;
        }
        .cc-cd-preview-panel--slides iframe { height: auto; min-height: 0; aspect-ratio: 16 / 9; align-self: center; }
    </style>
    @endpush
@endonce

{{-- Each lesson's Resources list is a split pane: a column of resource
     buttons on the left, one shared preview window on the right - same
     fetch-and-render pattern as the admin/teacher Course Details page
     (see FilePreviewService), just pointed at this page's own
     student-scoped preview-url route (student-panel-course.material-
     preview-url), which re-checks this student's enrollment server-side
     before resolving anything. --}}
@once
    @push('script')
    <script>
    (function () {
        function clearPanel(panel) {
            while (panel.firstChild) { panel.removeChild(panel.firstChild); }
        }

        function showMessage(panel, text, loading) {
            clearPanel(panel);
            panel.classList.remove('cc-cd-preview-panel--slides');
            var p = document.createElement('p');
            p.className = loading ? 'cc-cd-preview-loading' : 'cc-cd-preview-msg';
            p.textContent = text;
            panel.appendChild(p);
        }

        // A teacher's own note on this resource (see ProgramClassMaterial::
        // description) - shown above whatever else the preview resolves to,
        // or on its own for a resource that's pure instructions.
        function appendDescription(panel, description) {
            if (!description) { return; }
            var p = document.createElement('p');
            p.className = 'cc-cd-preview-desc';
            p.textContent = description;
            panel.appendChild(p);
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.cc-cd-res-btn');
            if (!btn) { return; }
            e.preventDefault();

            var split = btn.closest('.cc-cd-res-split');
            var panel = split ? split.querySelector('.cc-cd-preview-panel') : null;
            if (!panel) { return; }

            split.querySelectorAll('.cc-cd-res-btn[aria-pressed="true"]').forEach(function (other) {
                other.setAttribute('aria-pressed', 'false');
            });
            btn.setAttribute('aria-pressed', 'true');

            showMessage(panel, 'Loading preview…', true);

            fetch(btn.getAttribute('data-preview-url'), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    clearPanel(panel);
                    panel.classList.remove('cc-cd-preview-panel--slides');

                    if (data.type === 'pdf' || data.type === 'office' || data.type === 'slides' || data.type === 'video') {
                        panel.classList.toggle('cc-cd-preview-panel--slides', data.type === 'slides');
                        appendDescription(panel, data.description);
                        var frame = document.createElement('iframe');
                        frame.src = data.url;
                        if (data.type === 'video') { frame.setAttribute('allowfullscreen', ''); }
                        panel.appendChild(frame);
                    } else if (data.type === 'image') {
                        appendDescription(panel, data.description);
                        var img = document.createElement('img');
                        img.src = data.url;
                        img.alt = '';
                        panel.appendChild(img);
                    } else if (data.type === 'video_file') {
                        appendDescription(panel, data.description);
                        var video = document.createElement('video');
                        video.src = data.url;
                        video.controls = true;
                        video.style.maxWidth = '100%';
                        video.style.maxHeight = '100%';
                        panel.appendChild(video);
                    } else if (data.type === 'link') {
                        appendDescription(panel, data.description);
                        var a = document.createElement('a');
                        a.href = data.url;
                        a.target = '_blank';
                        a.rel = 'noopener';
                        a.className = 'cc-cd-preview-open-link';
                        a.textContent = 'Open link ↗';
                        panel.appendChild(a);
                    } else if (data.type === 'text') {
                        appendDescription(panel, data.description);
                        if (!data.description) {
                            showMessage(panel, 'No instructions added for this resource yet.');
                        }
                    } else if (data.type === 'denied') {
                        showMessage(panel, "This isn't available to you.");
                    } else {
                        appendDescription(panel, data.description);
                        var p = document.createElement('p');
                        p.className = 'cc-cd-preview-msg';
                        p.textContent = "This file type can't be previewed here — use Download instead.";
                        panel.appendChild(p);
                    }
                })
                .catch(function () {
                    showMessage(panel, "Couldn't load the preview. Try Download instead.");
                });
        });
    })();
    </script>
    @endpush
@endonce

@once
    @push('script')
    <script>
    (function () {
        // Same delegated "Browse" control as the teacher-side lesson form
        // (resources/views/program-class/_form.blade.php) - the real
        // input[type=file] is hidden (every one on the page gets
        // .hide()'d by the theme's own main.js), this is the visible
        // trigger + filename mirror that replaces it.
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.ot-browse-btn');
            if (!btn) return;
            var input = btn.closest('.ot_fileUploader')?.querySelector('input[type="file"]');
            if (input) input.click();
        });
        document.addEventListener('change', function (e) {
            if (!e.target.matches('.ot_fileUploader input[type="file"]')) return;
            var placeholder = e.target.closest('.ot_fileUploader')?.querySelector('input[type="text"]');
            if (placeholder && e.target.files && e.target.files[0]) {
                placeholder.value = e.target.files[0].name;
            }
        });
    })();
    </script>
    @endpush
@endonce
