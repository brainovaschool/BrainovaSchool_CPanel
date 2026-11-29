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
        @php
            $cd_coord_can_decide = $cd_is_coordinator
                && in_array((int) $pc->created_by, $cd_coordinatee_ids, true)
                && in_array($pc->review_status, [\App\Models\WebsiteSetup\ProgramClass::SUBMITTED, \App\Models\WebsiteSetup\ProgramClass::CHANGES_REQUESTED], true);
            // Admin can delete any lesson, any status (same
            // bypass used everywhere else); the owning
            // teacher only while it's still theirs to edit.
            $cd_can_delete = $cd_is_admin
                || ((int) $pc->created_by === (int) $cd_viewer_staff_id && $pc->isEditableByTeacher());
        @endphp
        @if ($cd_can_manage || $cd_is_coordinator || $cd_can_approve)
            <span class="cc-cd-status-tag cc-cd-status-tag--{{ $pc->review_status }}"><i></i>{{ \App\Models\WebsiteSetup\ProgramClass::REVIEW_STATUSES[$pc->review_status] ?? $pc->review_status }}</span>
        @endif
        @if ($cd_can_manage && !empty($pc->gradableItems()))
            <a href="{{ route('program-class.grade.edit', $pc->program_id) }}" class="cc-cd-grade-btn" title="Grade marks" onclick="event.stopPropagation();">
                <i class="fa-solid fa-marker"></i>
            </a>
        @endif
        @if ($cd_can_delete)
            <button type="button" class="cc-cd-delete-btn" title="Delete this lesson"
                onclick="event.stopPropagation(); delete_row('program-class/delete', {{ $pc->id }});">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        @endif
        <span class="cc-cd-lesson-chev">&#9662;</span>
    </summary>
    <div class="cc-cd-lesson-body">
        @php
            $cd_admin_can_decide = $cd_can_approve && in_array($pc->review_status, [\App\Models\WebsiteSetup\ProgramClass::SUBMITTED, \App\Models\WebsiteSetup\ProgramClass::COORDINATOR_REVIEWED], true);
            $cd_is_owner_or_admin = $cd_is_admin || (int) $pc->created_by === (int) $cd_viewer_staff_id;
        @endphp
        @if ($cd_admin_can_decide)
            <div class="cc-cd-manage-row">
                <p class="cc-cd-empty-sub">
                    Submitted by {{ trim(optional($pc->creator)->first_name . ' ' . optional($pc->creator)->last_name) ?: 'the teacher' }}
                    @if ($pc->review_status === \App\Models\WebsiteSetup\ProgramClass::COORDINATOR_REVIEWED)
                        &middot; reviewed by {{ trim(optional($pc->coordinator)->first_name . ' ' . optional($pc->coordinator)->last_name) ?: 'the coordinator' }}
                    @endif
                </p>
                @if ($pc->coordinator_feedback)
                    <p class="cc-cd-empty-sub" style="color:#6d28d9;"><strong>Coordinator's note:</strong> {{ $pc->coordinator_feedback }}</p>
                @endif
                <form action="{{ route('program-class-admin.decide', $pc->id) }}" method="post">
                    @csrf
                    <textarea name="feedback" class="form-control form-control-sm mb-2" rows="2" placeholder="Feedback for the teacher (optional, required if sending back)"></textarea>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" name="decision" value="approve" class="btn btn-sm ot-btn-primary">Approve</button>
                        <button type="submit" name="decision" value="request_changes" class="btn btn-sm btn-outline-danger" onclick="return confirm('Send this back to the teacher with your feedback?');">Request changes</button>
                    </div>
                </form>
            </div>
        @elseif ($cd_coord_can_decide)
            <div class="cc-cd-manage-row">
                <p class="cc-cd-empty-sub">
                    Submitted by {{ trim(optional($pc->creator)->first_name . ' ' . optional($pc->creator)->last_name) ?: 'the teacher' }}
                    @if ($pc->submitted_at) &middot; {{ $pc->submitted_at->diffForHumans() }} @endif
                </p>
                <form action="{{ route('program-class-coordinator.decide', $pc->id) }}" method="post">
                    @csrf
                    <textarea name="feedback" class="form-control form-control-sm mb-2" rows="2" placeholder="Feedback for the teacher (optional, required if sending back)"></textarea>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" name="decision" value="send_to_admin" class="btn btn-sm ot-btn-primary">Accept &amp; send to admin</button>
                        <button type="submit" name="decision" value="request_changes" class="btn btn-sm btn-outline-danger" onclick="return confirm('Send this back to the teacher with your feedback?');">Request changes</button>
                    </div>
                </form>
            </div>
        @elseif ($cd_can_manage && $cd_is_owner_or_admin && ($cd_is_admin || $pc->isEditableByTeacher()))
            <div class="cc-cd-manage-row">
                @if ($pc->review_status === \App\Models\WebsiteSetup\ProgramClass::CHANGES_REQUESTED)
                    @if ($pc->coordinator_feedback)
                        <p class="cc-cd-empty-sub" style="color:#b45309;"><strong>Coordinator's feedback:</strong> {{ $pc->coordinator_feedback }}</p>
                    @endif
                    @if ($pc->admin_feedback)
                        <p class="cc-cd-empty-sub" style="color:#b45309;"><strong>Admin's feedback:</strong> {{ $pc->admin_feedback }}</p>
                    @endif
                @endif
                {{-- An Admin can edit at ANY status, including Approved/live -
                     a Teacher only ever reaches this branch pre-approval
                     (isEditableByTeacher()), where "Submit for review" still
                     applies. Once Approved, submitting again is meaningless
                     (the repo itself refuses it), so that button is skipped
                     and the same "live" status line the read-only branch below
                     would otherwise show is kept visible here too. --}}
                @if ($pc->review_status === \App\Models\WebsiteSetup\ProgramClass::APPROVED)
                    <p class="cc-cd-empty-sub">Approved{{ $pc->approved_at ? ' ' . $pc->approved_at->diffForHumans() : '' }} — live on Course Details.</p>
                    <a href="{{ route('program-class.edit', $pc->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                @else
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('program-class.edit', $pc->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        <form action="{{ route('program-class.submit', $pc->id) }}" method="post" class="d-inline" onsubmit="return confirm('Submit this lesson for review?');">
                            @csrf
                            <button type="submit" class="btn btn-sm ot-btn-primary">Submit for review</button>
                        </form>
                    </div>
                @endif
            </div>
        @elseif ($cd_can_manage && $cd_is_owner_or_admin)
            <p class="cc-cd-empty-sub">
                @if ($pc->review_status === \App\Models\WebsiteSetup\ProgramClass::SUBMITTED)
                    Submitted — waiting on a coordinator or admin to review it.
                @elseif ($pc->review_status === \App\Models\WebsiteSetup\ProgramClass::COORDINATOR_REVIEWED)
                    Reviewed by the coordinator — waiting on admin's final approval.
                @elseif ($pc->review_status === \App\Models\WebsiteSetup\ProgramClass::APPROVED)
                    Approved{{ $pc->approved_at ? ' ' . $pc->approved_at->diffForHumans() : '' }} — live on Course Details.
                @endif
            </p>
        @elseif ($cd_is_coordinator && $pc->review_status === \App\Models\WebsiteSetup\ProgramClass::COORDINATOR_REVIEWED)
            <p class="cc-cd-empty-sub">Sent to admin — awaiting their decision.</p>
        @elseif ($cd_is_coordinator && $pc->review_status === \App\Models\WebsiteSetup\ProgramClass::APPROVED)
            <p class="cc-cd-empty-sub">Approved by admin.</p>
        @endif

        @if ($pc->description)
            <p class="cc-cd-desc cc-cd-desc--sm">{{ $pc->description }}</p>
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
                                        <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('program-class-material.preview-url', $m->id) }}">
                                            <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : '🔗' }}</span>
                                            <span class="cc-cd-res-name">{{ $m->label }}</span>
                                        </button>
                                        <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener">Download</a>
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
