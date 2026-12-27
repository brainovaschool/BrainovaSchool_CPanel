{{--
    Student-facing Progress & Report - same visual language as the admin
    version (resources/views/class-content/_progress-report-block.blade.php,
    reuses its .cc-pr-* class names) but shows only this one student's
    own scores, never a classmate's or a class average.

    Expects: $data['selectedProgram'] (Program, with Approved
    programClasses eager loaded) and $data['progress'] (from
    ProgramClassMarkRepository::progressForStudent()).
--}}
@php
    $spr_options       = $data['courseOptions'] ?? collect();
    $spr_selected      = $data['selectedProgram'] ?? null;
    $spr_progress      = $data['progress'] ?? null;
    $spr_allMode       = $data['allMode'] ?? false;
    $spr_blocks        = $data['courseBlocks'] ?? [];
    $spr_selectedParam = $data['selectedProgramParam'] ?? null;
    $spr_courseSeries  = $spr_progress['courseSeries'] ?? [];
@endphp

<div class="cc-pr">
    @if ($spr_options->isNotEmpty())
        <div class="cc-cd-card">
            <p class="cc-cd-label">Course</p>
            <form method="GET" class="cc-cd-select-form">
                <select name="program" class="cc-cd-select" onchange="this.form.submit()">
                    <option value="all" {{ $spr_allMode ? 'selected' : '' }}>All courses</option>
                    @foreach ($spr_options as $spr_opt)
                        <option value="{{ $spr_opt->id }}" {{ !$spr_allMode && $spr_selected && (int) $spr_selected->id === (int) $spr_opt->id ? 'selected' : '' }}>{{ $spr_opt->title }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif

    @if (!$spr_allMode && !$spr_selected)
        <div class="cc-cd-card">
            <p class="text-secondary mb-0" style="font-size: 13px;">You're not enrolled in any course in this category yet.</p>
        </div>
    @else
        <div class="cc-pr-cards">
            <div class="cc-pr-stat">
                <p class="cc-pr-stat-label">Lessons</p>
                <p class="cc-pr-stat-value">{{ collect($spr_blocks)->sum(fn ($spr_b) => $spr_b['program']->programClasses->count()) }}</p>
            </div>
            <div class="cc-pr-stat">
                <p class="cc-pr-stat-label">Items Graded</p>
                <p class="cc-pr-stat-value">{{ $spr_progress['graded'] }}/{{ $spr_progress['totalSlots'] }}</p>
            </div>
            <div class="cc-pr-stat">
                <p class="cc-pr-stat-label">Your Average</p>
                <p class="cc-pr-stat-value">{{ $spr_progress['pct'] !== null ? $spr_progress['pct'] . '%' : '—' }}</p>
            </div>
        </div>

        @if (!empty($spr_progress['scores']) || !empty($spr_courseSeries))
            <div class="cc-cd-card">
                <p class="cc-cd-label">Your score trend</p>
                <div style="height: 220px;"><canvas id="spr-chart"></canvas></div>
                @if (!$spr_allMode)
                    <div class="cc-pr-chart-legend">
                        <span><i style="background:var(--bn-turquoise,#0097b2);"></i>Score per lesson</span>
                        @if ($spr_progress['band'])<span><i style="background:rgba(var(--bn-turquoise-rgb,0,151,178),.18);"></i>Your own expected range</span>@endif
                    </div>
                    @if ($spr_progress['delta'] !== null)
                        <p class="mt-2 mb-0" style="font-size: 13px; color: #5b6472;">
                            Started at {{ $spr_progress['scores'][0] }}%, now at {{ end($spr_progress['scores']) }}%
                            &mdash; {{ $spr_progress['delta'] >= 0 ? 'up' : 'down' }} {{ abs($spr_progress['delta']) }} points since your first graded lesson here.
                        </p>
                    @endif
                @endif
            </div>
        @endif

        @foreach ($spr_blocks as $spr_block)
            @php
                $spr_block_program  = $spr_block['program'];
                $spr_block_progress = $spr_block['progress'];
            @endphp
            <div class="cc-cd-card">
                <p class="cc-cd-label">{{ count($spr_blocks) > 1 ? $spr_block_program->title . ' — Lesson-wise progress' : 'Lesson-wise progress' }}</p>
                @if ($spr_block_program->programClasses->isEmpty())
                    <p class="text-secondary mb-0" style="font-size: 13px;">No lessons published for this course yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="cc-pr-table">
                            <thead>
                                <tr>
                                    <th>Lesson</th>
                                    <th>Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($spr_block_program->programClasses as $pc)
                                    @php $spr_totals = $spr_block_progress['lessonRows'][$pc->id]['totals'] ?? null; @endphp
                                    @if ($spr_totals)
                                        <tr>
                                            <td>{{ $pc->title }}</td>
                                            <td>
                                                @if ($spr_totals['graded'] === 0)
                                                    <span class="text-secondary">—</span>
                                                @elseif ($spr_totals['possible'] > 0)
                                                    <span class="cc-pr-total">{{ $spr_totals['obtained'] }} / {{ $spr_totals['possible'] }}</span>
                                                    <span class="cc-pr-total-pct">{{ round($spr_totals['obtained'] / $spr_totals['possible'] * 100) }}%</span>
                                                @else
                                                    <span class="cc-pr-total">{{ $spr_totals['obtained'] }} marks</span>
                                                @endif
                                                @if ($spr_totals['graded'] > 0 && $spr_totals['graded'] < $spr_totals['count'])
                                                    <span class="cc-pr-total-partial">{{ $spr_totals['graded'] }}/{{ $spr_totals['count'] }} graded</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    @endif
</div>

@if (!empty($spr_progress['scores']) || !empty($spr_courseSeries))
    @push('script')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    (function () {
        var canvas = document.getElementById('spr-chart');
        if (!canvas || typeof Chart === 'undefined') return;
        var bodyStyle  = getComputedStyle(document.body);
        var primary    = (bodyStyle.getPropertyValue('--bn-turquoise') || '#0097b2').trim();
        var primaryRgb = (bodyStyle.getPropertyValue('--bn-turquoise-rgb') || '0,151,178').trim();
        var allMode    = @json($spr_allMode);

        if (allMode) {
            // One line per course rather than one merged line - each
            // course's own lesson count/sequence is unrelated to another's,
            // so there's no single x-axis that would mean the same thing
            // for both. The x-axis here is just "how many lessons in", not
            // a shared calendar - padded with null past a shorter course's
            // own last lesson so Chart.js leaves that line's series there.
            var courseSeries = @json($spr_courseSeries);
            var palette = [primary, (bodyStyle.getPropertyValue('--bn-purple') || '#8b7bf0').trim(), '#f59e0b', '#ec4899', '#10b981', '#ef4444'];
            var maxLessons = courseSeries.reduce(function (m, c) { return Math.max(m, c.scores.length); }, 0);
            var labels = [];
            for (var i = 1; i <= maxLessons; i++) { labels.push('L' + i); }

            var datasets = courseSeries.map(function (c, i) {
                var color = palette[i % palette.length];
                var data = labels.map(function (_, idx) { return idx < c.scores.length ? c.scores[idx] : null; });
                return { label: c.title, data: data, borderColor: color, backgroundColor: color, pointRadius: 4, borderWidth: 3, tension: .3, fill: false, spanGaps: false };
            });

            new Chart(canvas.getContext('2d'), {
                type: 'line',
                data: { labels: labels, datasets: datasets },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: true, position: 'bottom' } },
                    scales: { y: { beginAtZero: true, max: 100, ticks: { callback: function(v){return v+'%';} } }, x: { grid: { display: false } } }
                }
            });
            return;
        }

        var labels = @json($spr_progress['labels']);
        var scores = @json($spr_progress['scores']);
        var band   = @json($spr_progress['band']);
        var datasets = [];
        if (band) {
            datasets.push({ data: labels.map(function(){return band[0];}), borderWidth: 0, pointRadius: 0, fill: false });
            datasets.push({ data: labels.map(function(){return band[1];}), borderWidth: 0, pointRadius: 0, backgroundColor: 'rgba(' + primaryRgb + ',0.12)', fill: '-1' });
        }
        datasets.push({ data: scores, borderColor: primary, backgroundColor: primary, pointRadius: 4, borderWidth: 3, tension: .3, fill: false });
        new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: { labels: labels, datasets: datasets },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, max: 100, ticks: { callback: function(v){return v+'%';} } }, x: { grid: { display: false } } }
            }
        });
    })();
    </script>
    @endpush
@endif

@once
    @push('css')
    <style>
        {{-- Progress & Report is its own page now (the 3-page split), but
             still reuses Course Details' .cc-cd-card/.cc-cd-label class
             names - needs its own copy rather than relying on Course
             Details happening to be on the same page to supply them. --}}
        .cc-cd-card {
            background: #ffffff;
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-radius: 20px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        }
        .cc-cd-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.6rem; }
        .cc-pr-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .cc-pr-stat {
            background: #ffffff;
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-radius: 16px;
            padding: 1rem 1.1rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        }
        .cc-pr-stat-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.35rem; }
        .cc-pr-stat-value { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0; }
        .cc-pr-stat:nth-child(2) { border-top: 3px solid var(--bn-purple, #8b7bf0); }
        .cc-pr-stat:nth-child(2) .cc-pr-stat-value { color: var(--bn-purple, #8b7bf0); }
        .cc-pr-stat:nth-child(3) { border-top: 3px solid var(--bn-turquoise, #0097b2); }
        .cc-pr-stat:nth-child(3) .cc-pr-stat-value { color: var(--bn-turquoise-text, #007585); }
        .cc-pr-total { font-weight: 700; color: #0f172a; }
        .cc-pr-total-pct { margin-left: 6px; font-weight: 700; color: var(--bn-turquoise-text, #007585); background: rgba(var(--bn-turquoise-rgb, 0, 151, 178), .12); border-radius: 999px; padding: 2px 9px; font-size: 0.78rem; }
        .cc-pr-total-partial { display: block; margin-top: 2px; font-size: 0.72rem; color: #8b93a3; }
        .cc-pr-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        .cc-pr-table th { text-align: left; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: #8b93a3; padding: 0.6rem; border-bottom: 2px solid var(--ot-border-basic-table, #e4e7ec); }
        .cc-pr-table td { padding: 0.65rem 0.6rem; border-bottom: 1px solid #e4e7ec; color: #334155; }
        .cc-pr-table tbody tr:last-child td { border-bottom: none; }
        .cc-pr-table tbody tr:nth-child(even) { background: #f8f9fb; }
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
        .cc-pr-chart-legend { display: flex; gap: 16px; font-size: 11px; color: #5b6472; margin-top: 8px; }
        .cc-pr-chart-legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; margin-right: 4px; }
    </style>
    @endpush
@endonce
