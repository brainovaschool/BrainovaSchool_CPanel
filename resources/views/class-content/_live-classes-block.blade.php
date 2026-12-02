{{--
    "Live Classes" mini management block on Course Details - a teacher
    assigned to this Program (or an admin) schedules a meeting link + date/
    time; every student enrolled in this Program (Program::students()) gets
    a SystemNotification the moment it's saved (see
    ProgramLiveClassController::store()). Read-only for anyone else who can
    view this page (e.g. a Coordinator).

    Expects: $program (Program, with liveClasses loaded), $canManage (bool -
    whether to show the add-form and delete buttons).
--}}
@once
    @push('css')
    <style>
        {{-- This partial is dropped INSIDE Course Details' own "Course
             Overview" .cc-cd-card (same card the description/outcomes
             block above it sits in), not as a card of its own - matches
             how the Units loop right below it is laid out in that same
             card, rather than nesting another full card-on-card look. --}}
        .cc-cd-livecls { margin: 0.6rem 0 1rem; }
        .cc-cd-livecls-list { display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 0.85rem; }
        .cc-cd-livecls-row {
            display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;
            background: #fff; border: 1px solid #e2e8f0; border-left: 4px solid #0097b2;
            border-radius: 10px; padding: 0.65rem 0.9rem;
        }
        .cc-cd-livecls-row.is-past { border-left-color: #cbd5e1; opacity: 0.65; }
        .cc-cd-livecls-info { display: flex; flex-direction: column; flex: 1 1 220px; min-width: 0; }
        .cc-cd-livecls-title { font-weight: 700; color: #0f172a; font-size: 0.98rem; }
        .cc-cd-livecls-when { font-size: 0.87rem; color: #64748b; }
        .cc-cd-livecls-link {
            font-weight: 700; font-size: 0.9rem; color: #fff; background: #0097b2;
            padding: 0.45rem 0.9rem; border-radius: 8px; text-decoration: none; flex-shrink: 0;
        }
        .cc-cd-livecls-link:hover { opacity: 0.9; color: #fff; }
        .cc-cd-livecls-form {
            display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center;
            background: #f8f9fb; border: 1px dashed var(--ot-border-basic-table, #e4e7ec);
            border-radius: 10px; padding: 0.75rem;
        }
        .cc-cd-livecls-form input[type="text"] { flex: 1 1 220px; min-width: 180px; }
        .cc-cd-livecls-form input[type="url"] { flex: 1 1 260px; min-width: 200px; }
        .cc-cd-livecls-form input[type="date"],
        .cc-cd-livecls-form input[type="time"] { flex: 0 1 150px; min-width: 130px; }
    </style>
    @endpush
@endonce

<div class="cc-cd-livecls">
    <p class="cc-cd-info-heading" style="margin-bottom: 0.6rem;">Live Classes</p>

    @if ($program->liveClasses->isNotEmpty())
        <div class="cc-cd-livecls-list">
            @foreach ($program->liveClasses->sortBy('starts_at') as $lc)
                <div class="cc-cd-livecls-row {{ $lc->starts_at->isPast() ? 'is-past' : '' }}" id="row_{{ $lc->id }}">
                    <div class="cc-cd-livecls-info">
                        <span class="cc-cd-livecls-title">{{ $lc->title ?: 'Live class' }}</span>
                        <span class="cc-cd-livecls-when">{{ $lc->starts_at->format('D, d M Y - g:i A') }}</span>
                    </div>
                    <a href="{{ $lc->meeting_link }}" target="_blank" rel="noopener" class="cc-cd-livecls-link">Open link &#8599;</a>
                    @if ($canManage)
                        <button type="button" class="cc-cd-delete-btn" onclick="delete_row('program-live-class', {{ $lc->id }})" title="Delete">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <p class="text-secondary mb-0" style="font-size: 15px;">No live classes scheduled yet.</p>
    @endif

    @if ($canManage)
        <form method="POST" action="{{ route('program-live-class.store', $program->id) }}" class="cc-cd-livecls-form mt-3">
            @csrf
            <input type="text" name="title" class="form-control ot-input" placeholder="Title (optional, e.g. Week 3 session)" maxlength="150">
            <input type="url" name="meeting_link" class="form-control ot-input" placeholder="Meeting link (Zoom / Google Meet URL)" required>
            <input type="date" name="class_date" class="form-control ot-input" required>
            <input type="time" name="class_time" class="form-control ot-input" required>
            <button type="submit" class="btn btn-primary">Schedule &amp; notify enrolled students</button>
        </form>
    @endif
</div>
