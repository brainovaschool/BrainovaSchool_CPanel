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
    $cd_chips = [];
    if ($pc->materials->isNotEmpty()) { $cd_chips[] = ['📎', $pc->materials->count(), 'materials']; }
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

        @if ($pc->materials->isNotEmpty() || $cd_can_manage)
            <details class="cc-cd-sub" data-section="materials" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--resources">Resources</span>
                    <span class="cc-cd-sub-count">{{ $pc->materials->count() }}</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    @if ($pc->materials->isNotEmpty())
                        <div class="cc-cd-res-split">
                            <div class="cc-cd-res-list-col">
                                <ul class="cc-cd-res-list">
                                    @foreach ($pc->materials->sortBy('sort_order') as $m)
                                        @if ($m->is_visible || $cd_can_manage)
                                            <li class="cc-cd-res-item" style="opacity: {{ $m->is_visible ? '1' : '.5' }};">
                                                <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('program-class-material.preview-url', $m->id) }}">
                                                    <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : ($m->url ? '🔗' : '📝') }}</span>
                                                    <span class="cc-cd-res-name">{{ $m->label }}</span>
                                                </button>
                                                @if ($m->storage_key || $m->url)
                                                    <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener">Download</a>
                                                @endif
                                                @if ($cd_can_manage)
                                                    <label class="cc-cd-visibility-toggle" title="Visible to students">
                                                        <input type="checkbox" class="visibility-toggle-checkbox" data-toggle-url="{{ route('program-class-material.toggle-visibility', $m->id) }}" {{ $m->is_visible ? 'checked' : '' }}>
                                                    </label>
                                                    <form action="{{ route('program-class-material.destroy', $m->id) }}" method="post" class="d-inline" onsubmit="return confirm('Remove this resource?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="cc-cd-download-btn" style="color:#dc2626; background:none; border:0; padding:0;">Delete</button>
                                                    </form>
                                                @endif
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                            <div class="cc-cd-res-preview-col">
                                <div class="cc-cd-preview-panel cc-cd-preview-panel--empty">
                                    <p class="cc-cd-preview-msg">Select a resource on the left to preview it here.</p>
                                </div>
                            </div>
                        </div>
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

        @if ($pc->hasQuiz())
            {{-- Quiz has no generic file attachment of its own - just the
                 plain link, or the real take-quiz page once a question
                 CSV is attached (see QuizEngineService). --}}
            @php $cd_quizUrl = $pc->quiz_link_url; @endphp
            <details class="cc-cd-sub" data-section="quiz" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--quiz">Quiz</span>
                    <span class="cc-cd-sub-count">1</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <p class="cc-cd-desc cc-cd-desc--sm cc-cd-sub-title">{{ $pc->quiz_title }}</p>
                    @if ($pc->quiz_description)
                        <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->quiz_description }}</p>
                    @endif
                    @if ($cd_quizUrl)
                        <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $cd_quizUrl }}" target="_blank" rel="noopener">Open quiz &rarr;</a></p>
                    @endif
                </div>
            </details>
        @endif

        @if ($pc->hasProject())
            @php $cd_projectUrl = $pc->hasFile('project') ? $pc->fileDownloadUrl('project') : $pc->project_link_url; @endphp
            <details class="cc-cd-sub" data-section="project" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--project">Project</span>
                    <span class="cc-cd-sub-count">1</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <p class="cc-cd-desc cc-cd-desc--sm cc-cd-sub-title">{{ $pc->project_title }}</p>
                    @if ($pc->project_description)
                        <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->project_description }}</p>
                    @endif
                    @if ($cd_projectUrl)
                        <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $cd_projectUrl }}" target="_blank" rel="noopener">Open project &rarr;</a></p>
                    @endif
                </div>
            </details>
        @endif

        @if ($pc->hasWorksheet())
            @php $cd_worksheetUrl = $pc->hasFile('worksheet') ? $pc->fileDownloadUrl('worksheet') : $pc->worksheet_link_url; @endphp
            <details class="cc-cd-sub" data-section="worksheet" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--worksheet">Worksheet</span>
                    <span class="cc-cd-sub-count">1</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <p class="cc-cd-desc cc-cd-desc--sm cc-cd-sub-title">{{ $pc->worksheet_title }}</p>
                    @if ($pc->worksheet_description)
                        <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->worksheet_description }}</p>
                    @endif
                    @if ($cd_worksheetUrl)
                        <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $cd_worksheetUrl }}" target="_blank" rel="noopener">Open worksheet &rarr;</a></p>
                    @endif
                </div>
            </details>
        @endif

        @if ($pc->hasAssignment())
            @php $cd_assignmentUrl = $pc->hasFile('assignment') ? $pc->fileDownloadUrl('assignment') : $pc->assignment_link_url; @endphp
            <details class="cc-cd-sub" data-section="assignment" open>
                <summary>
                    <span class="cc-cd-section-pill cc-cd-section-pill--assignment">Assignment</span>
                    <span class="cc-cd-sub-count">1</span>
                    <span class="cc-cd-sub-chev">&#9662;</span>
                </summary>
                <div class="cc-cd-sub-body">
                    <p class="cc-cd-desc cc-cd-desc--sm cc-cd-sub-title">{{ $pc->assignment_title }}</p>
                    @if ($pc->assignment_description)
                        <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->assignment_description }}</p>
                    @endif
                    @if ($cd_assignmentUrl)
                        <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $cd_assignmentUrl }}" target="_blank" rel="noopener">Open assignment &rarr;</a></p>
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
