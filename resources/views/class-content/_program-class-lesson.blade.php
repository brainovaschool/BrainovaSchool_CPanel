{{--
    One Program Class lesson's full <details> row - extracted verbatim from
    the old single @forelse body so it can be @include'd both for a lesson
    grouped under a Unit/Module and for one still rendering flat (no
    program_module_id set yet). @include COPIES the parent's variables in
    rather than sharing them live, so $cd_num must already be incremented by
    the caller for THIS lesson before @include'ing this partial - this
    partial only ever reads it, never increments it itself (incrementing
    here would be invisible to the caller's own copy of $cd_num once this
    include returns, numbering every lesson "1"). This still expects the
    same $pc plus the other $cd_* variables the parent block already
    computed (see _course-details-block.blade.php).
--}}
@php
    // "Curriculum overview" is a whole-course resource, shown once at the
    // top of the page (see _course-details-block.blade.php), not here - a
    // "Module ... test" belongs after this Module's lessons instead, even
    // when it was actually added to this one (see $cd_isModuleLevelTest,
    // same file) - and a Material that just repeats this lesson's own
    // Worksheet/Assignment/Project/Quiz (see ProgramClass::
    // materialDuplicatesGradableField()) is left out too, since the
    // dedicated field below already covers it. None of these are deleted,
    // only left out of this list.
    $cd_isCurriculumOverview = fn ($label) => trim(strtolower((string) $label)) === 'curriculum overview';
    $cd_isModuleLevelTest = fn ($label) => (bool) preg_match('/^module\s+\d+(\.\d+)*\s+test\b/i', trim((string) $label));
    $cd_visibleMaterials = $pc->materials->reject(fn ($m) => $cd_isCurriculumOverview($m->label) || $cd_isModuleLevelTest($m->label) || $pc->materialDuplicatesGradableField($m));

    $cd_chips = [];
    if ($cd_visibleMaterials->isNotEmpty()) { $cd_chips[] = ['📎', $cd_visibleMaterials->count(), 'materials']; }
    if ($pc->hasQuiz()) { $cd_chips[] = ['❓', 1, 'quiz']; }
    if ($pc->hasProject()) { $cd_chips[] = ['🏆', 1, 'project']; }
    if ($pc->hasWorksheet()) { $cd_chips[] = ['📝', 1, 'worksheet']; }
    if ($pc->hasAssignment()) { $cd_chips[] = ['📋', 1, 'assignment']; }
    if ($pc->activities->isNotEmpty()) { $cd_chips[] = ['✏️', $pc->activities->count(), 'activities']; }
    if ($pc->outcomes->isNotEmpty()) { $cd_chips[] = ['🎯', $pc->outcomes->count(), 'outcomes']; }
@endphp
<details id="row_{{ $pc->id }}" class="cc-cd-lesson cc-cd-lesson--{{ $pc->review_status }}" {{ $cd_num === 1 ? 'open' : '' }}>
    <summary class="cc-cd-lesson-summary">
        <span class="cc-cd-lesson-num cc-cd-lesson-num--{{ $pc->review_status }}">{{ $cd_num }}</span>
        <span class="cc-cd-lesson-title">
            {{ $pc->title }}
            @if ($cd_chips)
                <span class="cc-cd-chip-row">
                    @foreach ($cd_chips as [$icon, $count, $target])
                        <span class="cc-cd-chip" data-target="{{ $target }}" title="Show just this">{{ $icon }}@if($count > 1) {{ $count }}@endif</span>
                    @endforeach
                </span>
            @endif
        </span>
        @if ($cd_can_manage || $cd_is_coordinator || $cd_can_approve)
            <span class="cc-cd-status-tag cc-cd-status-tag--{{ $pc->review_status }}"><i></i>{{ \App\Models\WebsiteSetup\ProgramClass::REVIEW_STATUSES[$pc->review_status] ?? $pc->review_status }}</span>
        @endif
        <span class="cc-cd-lesson-chev">&#9662;</span>
    </summary>
    <div class="cc-cd-lesson-body">
        {{-- Adding/editing a lesson (Project/Quiz/Worksheet/Assignment,
             Submit for review, Approve/Request changes, Delete) now all
             happens from Units & Modules instead of here - Course Details
             is a read-only display of what's there, plus Resources below,
             which stays editable right here. --}}

        @if ($pc->description)
            <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->description }}</p>
        @endif

        @if ($cd_visibleMaterials->isNotEmpty() || $cd_can_manage || $pc->hasQuiz() || $pc->hasProject() || $pc->hasWorksheet() || $pc->hasAssignment())
            @php
                // A teacher/admin previews a quiz (its questions + correct
                // answers + accuracy stats), rather than attempting and
                // submitting it like a student does - quiz_link_url points
                // at the student-only take-quiz page, so a CSV-backed quiz
                // links to its Quiz Analytics view instead here; a plain
                // typed-in link (no questions ever attached) still just
                // opens that same link.
                $cd_quizIsCsv = $pc->hasQuiz() && $pc->hasQuizQuestions();
                $cd_quizUrl   = $cd_quizIsCsv ? route('program-class.quiz-analytics', $pc->id) : $pc->quiz_link_url;
                $cd_quizCanReviewRevision = $pc->hasPendingRevision('quiz') && ($cd_can_approve || ($cd_is_coordinator && in_array($pc->pending_quiz_submitted_by, $cd_coordinatee_ids)));

                // Project/Worksheet/Assignment join the same Resources list as plain
                // open/download rows (instead of each getting its own disconnected box
                // below, which is what made some courses look so different from others -
                // same file-wins-over-a-typed-link rule Materials already uses. $type is
                // carried along too (not just for display) so the Upload/Mod/review UI
                // below can call ProgramClass::hasPendingRevision($type) etc. per item.
                $cd_extraItems = [];
                if ($pc->hasProject())    { $cd_extraItems[] = ['project',    '🏆', 'Project',    \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($pc->project_title),    $pc->project_description,    $pc->hasFile('project')    ? $pc->fileDownloadUrl('project')    : $pc->project_link_url]; }
                if ($pc->hasWorksheet())  { $cd_extraItems[] = ['worksheet',  '📝', 'Worksheet',  \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($pc->worksheet_title),  $pc->worksheet_description,  $pc->hasFile('worksheet')  ? $pc->fileDownloadUrl('worksheet')  : $pc->worksheet_link_url]; }
                if ($pc->hasAssignment()) { $cd_extraItems[] = ['assignment', '📋', 'Assignment', \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($pc->assignment_title), $pc->assignment_description, $pc->hasFile('assignment') ? $pc->fileDownloadUrl('assignment') : $pc->assignment_link_url]; }
            @endphp
            <details class="cc-cd-sub" data-section="materials" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--resources">Resources</span>
                    <span class="cc-cd-sub-count">{{ $cd_visibleMaterials->count() + count($cd_extraItems) }}</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    @if ($cd_visibleMaterials->isNotEmpty() || $cd_extraItems)
                        <div class="cc-cd-res-split">
                            <div class="cc-cd-res-list-col">
                                <ul class="cc-cd-res-list">
                                    {{-- Course Details is read-only for Resources now except for
                                         this one thing - add/delete/visibility still only happen
                                         on Units & Modules, but whoever manages this lesson can
                                         upload a replacement file/link for a Resource right here.
                                         That upload sits in pending_* (see ProgramClassMaterial::
                                         hasPendingRevision()) and never touches what's live, so
                                         everyone else keeps seeing the original until a Coordinator
                                         (if one's assigned) and then Admin approve it. --}}
                                    @foreach ($cd_visibleMaterials->sortBy('sort_order') as $m)
                                        @if ($cd_is_admin || $m->visible_to_staff)
                                            @php
                                                $cd_canReviewRevision = $m->hasPendingRevision() && ($cd_can_approve || ($cd_is_coordinator && in_array($m->pending_submitted_by, $cd_coordinatee_ids)));
                                            @endphp
                                            <li class="cc-cd-res-item-wrap">
                                                <div class="cc-cd-res-item">
                                                    <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('program-class-material.preview-url', $m->id) }}">
                                                        <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : ($m->url ? '🔗' : '📝') }}</span>
                                                        <span class="cc-cd-res-name">{{ \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($m->label) }}</span>
                                                    </button>
                                                    @if ($m->hasPendingRevision())
                                                        <span class="cc-cd-mod-badge" title="A teacher's update is waiting for review">Mod pending</span>
                                                    @endif
                                                    @if ($cd_can_manage)
                                                        <button type="button" class="cc-cd-rename-btn" title="Rename" data-rename-url="{{ route('program-class-material.update-label', $m->id) }}">✏️</button>
                                                    @endif
                                                    @if ($cd_can_manage)
                                                        <label class="cc-cd-gradable-check" title="Students submit work for this; grade it on the Progress tab's Grade page">
                                                            <input type="checkbox" class="cc-cd-gradable-toggle" data-gradable-url="{{ route('program-class-material.set-gradable', $m->id) }}" {{ $m->is_gradable ? 'checked' : '' }}>
                                                            <span>Grade</span>
                                                        </label>
                                                        <input type="number" min="0" step="1" inputmode="numeric" title="Max marks" class="form-control form-control-sm cc-cd-gradable-marks" data-gradable-url="{{ route('program-class-material.set-gradable', $m->id) }}" style="display:{{ $m->is_gradable ? 'inline-block' : 'none' }};" value="{{ $m->max_marks !== null ? (int) round($m->max_marks) : '' }}">
                                                    @elseif ($m->isGradable())
                                                        <span class="cc-cd-gradable-badge" title="Students submit work for this; grade it on the Progress tab's Grade page">🎓 Gradable</span>
                                                    @endif
                                                    @if (($m->storage_key || $m->url) && ($cd_is_admin || $m->allow_download_staff))
                                                        <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener" title="Download"><i class="fa-solid fa-circle-down"></i></a>
                                                    @endif
                                                    @if ($cd_can_manage && $pc->isApproved())
                                                        <label class="cc-cd-release-switch" title="Release to students">
                                                            <input type="checkbox" class="cc-cd-release-toggle" data-toggle-url="{{ route('program-class-material.toggle-visibility', $m->id) }}" data-toggle-field="students" {{ $m->is_visible ? 'checked' : '' }}>
                                                            <span class="cc-cd-release-track"></span>
                                                            <span class="cc-cd-release-label">{{ $m->is_visible ? 'Show' : 'Hide' }}</span>
                                                        </label>
                                                    @endif
                                                </div>

                                                @if ($cd_can_manage && !$m->hasPendingRevision())
                                                    <details class="cc-cd-upload-details">
                                                        <summary class="cc-cd-upload-summary" title="Upload a replacement"><i class="fa-solid fa-circle-up"></i></summary>
                                                        <form action="{{ route('program-class-material.upload-revision', $m->id) }}" method="post" enctype="multipart/form-data" class="cc-cd-res-add-form">
                                                            @csrf
                                                            <div class="ot_fileUploader left-side">
                                                                <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                                                                <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
                                                                <input type="file" class="d-none" name="pending_file">
                                                            </div>
                                                            <input type="text" name="pending_url" class="form-control ot-input" placeholder="or paste a link">
                                                            <input type="text" name="pending_description" class="form-control ot-input" placeholder="What changed? (optional)">
                                                            <button type="submit" class="btn btn-sm ot-btn-primary">Submit for review</button>
                                                        </form>
                                                        <p class="cc-cd-empty-sub">The current file stays live for students until this is approved.</p>
                                                    </details>
                                                @endif

                                                @if ($m->hasPendingRevision())
                                                    <div class="cc-cd-mod-review">
                                                        <p class="cc-cd-desc cc-cd-desc--sm">
                                                            Pending update{{ $m->pending_original_filename ? ': ' . $m->pending_original_filename : '' }}
                                                            @if ($m->pending_description)
                                                                &mdash; {{ $m->pending_description }}
                                                            @endif
                                                            <a href="{{ route('program-class-material.pending-preview', $m->id) }}" target="_blank" rel="noopener">Preview update &rarr;</a>
                                                        </p>
                                                        @if ($cd_canReviewRevision)
                                                            <form action="{{ $cd_can_approve ? route('program-class-material.admin-decide-revision', $m->id) : route('program-class-material.coordinator-decide-revision', $m->id) }}" method="post" class="cc-cd-res-add-form">
                                                                @csrf
                                                                <input type="text" name="feedback" class="form-control ot-input" placeholder="Feedback (optional)">
                                                                <button type="submit" name="decision" value="{{ $cd_can_approve ? 'approve' : 'send_to_admin' }}" class="btn btn-sm ot-btn-primary">{{ $cd_can_approve ? 'Approve' : 'Send to Admin' }}</button>
                                                                <button type="submit" name="decision" value="request_changes" class="btn btn-sm btn-outline-danger">Request changes</button>
                                                            </form>
                                                        @elseif ($m->pendingAwaitingAdminOnly())
                                                            <p class="cc-cd-empty-sub">Reviewed by a coordinator &mdash; awaiting Admin's approval.</p>
                                                        @else
                                                            <p class="cc-cd-empty-sub">Waiting for review.</p>
                                                        @endif
                                                    </div>
                                                @endif
                                            </li>
                                        @endif
                                    @endforeach
                                    @foreach ($cd_extraItems as [$cd_type, $cd_icon, $cd_kind, $cd_title, $cd_desc, $cd_url])
                                        @php
                                            $cd_extraHasPending = $pc->hasPendingRevision($cd_type);
                                            $cd_extraCanReview  = $cd_extraHasPending && ($cd_can_approve || ($cd_is_coordinator && in_array($pc->{"pending_{$cd_type}_submitted_by"}, $cd_coordinatee_ids)));
                                        @endphp
                                        <li class="cc-cd-res-item-wrap">
                                            <div class="cc-cd-res-item">
                                                <span class="cc-cd-res-btn">
                                                    <span class="cc-cd-ico">{{ $cd_icon }}</span>
                                                    <span class="cc-cd-res-name">{{ $cd_title }}</span>
                                                </span>
                                                @if ($cd_extraHasPending)
                                                    <span class="cc-cd-mod-badge" title="A teacher's update is waiting for review">Mod pending</span>
                                                @endif
                                                @if ($cd_url)
                                                    <a class="cc-cd-download-btn" href="{{ $cd_url }}" target="_blank" rel="noopener" title="Open"><i class="fa-solid fa-circle-down"></i></a>
                                                @endif
                                                @if ($cd_can_manage && $pc->isApproved())
                                                    <label class="cc-cd-release-switch" title="Release to students">
                                                        <input type="checkbox" class="cc-cd-release-toggle" data-toggle-url="{{ route('program-class-file.toggle-visibility', [$pc->id, $cd_type]) }}" {{ $pc->{"{$cd_type}_visible"} ? 'checked' : '' }}>
                                                        <span class="cc-cd-release-track"></span>
                                                        <span class="cc-cd-release-label">{{ $pc->{"{$cd_type}_visible"} ? 'Show' : 'Hide' }}</span>
                                                    </label>
                                                @endif
                                            </div>

                                            @if ($cd_can_manage && !$cd_extraHasPending)
                                                <details class="cc-cd-upload-details">
                                                    <summary class="cc-cd-upload-summary" title="Upload a replacement"><i class="fa-solid fa-circle-up"></i></summary>
                                                    <form action="{{ route('program-class-file.upload-revision', [$pc->id, $cd_type]) }}" method="post" enctype="multipart/form-data" class="cc-cd-res-add-form">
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
                                                    <p class="cc-cd-empty-sub">The current one stays live until this is approved.</p>
                                                </details>
                                            @endif

                                            @if ($cd_extraHasPending)
                                                <div class="cc-cd-mod-review">
                                                    <p class="cc-cd-desc cc-cd-desc--sm">
                                                        Pending update
                                                        @if ($pc->{"pending_{$cd_type}_description"})
                                                            &mdash; {{ $pc->{"pending_{$cd_type}_description"} }}
                                                        @endif
                                                        <a href="{{ route('program-class-file.pending-preview', [$pc->id, $cd_type]) }}" target="_blank" rel="noopener">Preview update &rarr;</a>
                                                    </p>
                                                    @if ($cd_extraCanReview)
                                                        <form action="{{ $cd_can_approve ? route('program-class-file.admin-decide-revision', [$pc->id, $cd_type]) : route('program-class-file.coordinator-decide-revision', [$pc->id, $cd_type]) }}" method="post" class="cc-cd-res-add-form">
                                                            @csrf
                                                            <input type="text" name="feedback" class="form-control ot-input" placeholder="Feedback (optional)">
                                                            <button type="submit" name="decision" value="{{ $cd_can_approve ? 'approve' : 'send_to_admin' }}" class="btn btn-sm ot-btn-primary">{{ $cd_can_approve ? 'Approve' : 'Send to Admin' }}</button>
                                                            <button type="submit" name="decision" value="request_changes" class="btn btn-sm btn-outline-danger">Request changes</button>
                                                        </form>
                                                    @elseif ($pc->pendingAwaitingAdminOnly($cd_type))
                                                        <p class="cc-cd-empty-sub">Reviewed by a coordinator &mdash; awaiting Admin's approval.</p>
                                                    @else
                                                        <p class="cc-cd-empty-sub">Waiting for review.</p>
                                                    @endif
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @if ($pc->hasQuiz())
                                @include('class-content._program-class-quiz-row', ['cd_quiz_alone' => false])
                            @endif
                            </div>
                            <div class="cc-cd-res-preview-col">
                                <div class="cc-cd-preview-panel cc-cd-preview-panel--empty">
                                    <p class="cc-cd-preview-msg">Select a resource on the left to preview it here.</p>
                                </div>
                            </div>
                        </div>
                    @elseif ($pc->hasQuiz())
                        @include('class-content._program-class-quiz-row', ['cd_quiz_alone' => true])
                    @else
                        <p class="cc-cd-empty-sub">No resources added yet.</p>
                    @endif

                    @if ($cd_can_manage)
                        <form action="{{ route('program-class-material.quick-add', $pc->id) }}" method="post" enctype="multipart/form-data" class="cc-cd-res-add-form">
                            @csrf
                            <input type="text" name="label" class="form-control ot-input" placeholder="Label, e.g. Extra worksheet" required>
                            <input type="text" name="url" class="form-control ot-input" placeholder="Link (optional)">
                            <input type="text" name="description" class="form-control ot-input" placeholder="Instructions (optional - can stand alone, no file/link needed)">
                            <div class="ot_fileUploader left-side">
                                <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                                <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-sm ot-btn-primary">Browse</span></button>
                                <input type="file" class="d-none" name="file">
                            </div>
                            <button type="submit" class="btn btn-sm ot-btn-primary">Add resource</button>
                        </form>
                    @endif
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
