{{--
    Parent-facing Course Details content: which lesson the child is on, how
    far through the course that is, and how they're scoring overall. No
    lesson plans/presentations/worksheets/files of any kind - that's the
    student's own Course Details page, not this one.

    Expects: $data['courseOptions'], $data['selectedProgram'],
    $data['progress'] (ProgramClassMarkRepository::progressForStudent()),
    $data['currentLesson'], $data['releasedLessons'], $data['totalLessons'],
    $data['student'].
--}}
@php
    $pcd_options  = $data['courseOptions'] ?? collect();
    $pcd_selected = $data['selectedProgram'] ?? null;
    $pcd_progress = $data['progress'] ?? null;
    $pcd_lesson   = $data['currentLesson'] ?? null;
    $pcd_released = $data['releasedLessons'] ?? 0;
    $pcd_total    = $data['totalLessons'] ?? 0;
    $pcd_childName = $data['student']->first_name ?? 'Your child';

    $pcd_statusCopy = [
        'ahead'         => ['label' => 'Ahead of pace',        'class' => 'pcd-badge-ahead'],
        'on_track'      => ['label' => 'On track',             'class' => 'pcd-badge-track'],
        'needs_support' => ['label' => 'Could use some support', 'class' => 'pcd-badge-support'],
        'baseline'      => ['label' => 'Just getting started', 'class' => 'pcd-badge-baseline'],
    ];
@endphp

<div class="cc-cd">
    <div class="cc-cd-card">
        <p class="cc-cd-label">Course</p>
        @if ($pcd_options->isEmpty())
            <p class="text-secondary mb-0" style="font-size: 15px;">{{ $pcd_childName }} isn't enrolled in any course in this category yet.</p>
        @else
            <form method="GET" class="cc-cd-select-form">
                <select name="program" class="cc-cd-select" onchange="this.form.submit()">
                    @foreach ($pcd_options as $pcd_opt)
                        <option value="{{ $pcd_opt->id }}" {{ $pcd_selected && (int) $pcd_selected->id === (int) $pcd_opt->id ? 'selected' : '' }}>{{ $pcd_opt->title }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if ($pcd_selected)
        <div class="cc-cd-card">
            <p class="cc-cd-label">Where {{ $pcd_childName }} is</p>

            @if ($pcd_lesson)
                <p class="pcd-lesson-title">{{ $pcd_lesson->title }}</p>
                @if ($pcd_lesson->module)
                    <p class="text-secondary mb-2" style="font-size: 13px;">{{ $pcd_lesson->module->title }}</p>
                @endif

                @if ($pcd_total > 0)
                    <div class="pcd-bar"><div class="pcd-bar-fill" style="width: {{ round($pcd_released / $pcd_total * 100) }}%"></div></div>
                    <p class="text-secondary mt-2 mb-0" style="font-size: 13px;">{{ $pcd_released }} of {{ $pcd_total }} lessons released so far</p>
                @endif
            @else
                <p class="text-secondary mb-0" style="font-size: 15px;">No lessons have been released for this course yet.</p>
            @endif
        </div>

        <div class="cc-cd-card">
            <p class="cc-cd-label">How {{ $pcd_childName }} is doing</p>

            @if (!$pcd_progress || $pcd_progress['totalSlots'] === 0)
                <p class="text-secondary mb-0" style="font-size: 15px;">No graded work yet for this course.</p>
            @else
                <div class="cc-pr-cards mb-3">
                    <div class="cc-pr-stat">
                        <p class="cc-pr-stat-label">Items Graded</p>
                        <p class="cc-pr-stat-value">{{ $pcd_progress['graded'] }}/{{ $pcd_progress['totalSlots'] }}</p>
                    </div>
                    <div class="cc-pr-stat">
                        <p class="cc-pr-stat-label">Average Score</p>
                        <p class="cc-pr-stat-value">{{ $pcd_progress['pct'] !== null ? $pcd_progress['pct'] . '%' : '—' }}</p>
                    </div>
                </div>

                @php $pcd_status = $pcd_statusCopy[$pcd_progress['status']] ?? null; @endphp
                @if ($pcd_status)
                    <span class="pcd-badge {{ $pcd_status['class'] }}">{{ $pcd_status['label'] }}</span>
                @endif

                @if ($pcd_progress['delta'] !== null)
                    <p class="mt-2 mb-0" style="font-size: 13px; color: #5b6472;">
                        Started at {{ $pcd_progress['scores'][0] }}%, now at {{ end($pcd_progress['scores']) }}%
                        &mdash; {{ $pcd_progress['delta'] >= 0 ? 'up' : 'down' }} {{ abs($pcd_progress['delta']) }} points since the first graded lesson.
                    </p>
                @endif
            @endif
        </div>

        <div class="cc-cd-card">
            <p class="cc-cd-label mb-2">Want more detail?</p>
            <a href="{{ route('parent-panel-course.weekly-report') }}" class="btn btn-sm ot-btn-primary">See Progress & Report</a>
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
            box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        }
        .cc-cd-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.6rem; }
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
        .cc-pr-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; }
        .cc-pr-stat {
            background: #ffffff;
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-radius: 16px;
            padding: 1rem 1.1rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        }
        .cc-pr-stat-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.35rem; }
        .cc-pr-stat-value { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0; }
        .cc-pr-stat:nth-child(2) { border-top: 3px solid var(--bn-turquoise, #0097b2); }
        .cc-pr-stat:nth-child(2) .cc-pr-stat-value { color: var(--bn-turquoise-text, #007585); }

        .pcd-lesson-title { font-size: 1.2rem; font-weight: 700; color: #0f172a; margin: 0 0 0.2rem; }
        .pcd-bar { background: #eef0f3; border-radius: 999px; height: 10px; overflow: hidden; }
        .pcd-bar-fill { background: var(--bn-turquoise, #0097b2); height: 100%; border-radius: 999px; }

        .pcd-badge { display: inline-block; font-size: 0.8rem; font-weight: 700; padding: 5px 14px; border-radius: 999px; }
        .pcd-badge-ahead   { background: rgba(16, 185, 129, .12); color: #0f7a5c; }
        .pcd-badge-track   { background: rgba(var(--bn-turquoise-rgb, 0, 151, 178), .12); color: var(--bn-turquoise-text, #007585); }
        .pcd-badge-support { background: rgba(245, 158, 11, .14); color: #92600a; }
        .pcd-badge-baseline{ background: #eef0f3; color: #5b6472; }
    </style>
    @endpush
@endonce
