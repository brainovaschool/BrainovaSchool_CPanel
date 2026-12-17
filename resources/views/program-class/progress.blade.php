@extends('backend.master')
@section('title') {{ @$data['title'] }} @endsection

@push('css')
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ global_asset('backend/assets/css/homework-teacher-gamified.css') }}">
@endpush

@section('content')
<div class="page-content homework-index-page hw-gamified">

    <div class="hw-game-hero mt-20">
        <div class="hw-game-hero-inner row align-items-start g-3">
            <div class="col-lg">
                <p class="hw-game-eyebrow">Mission control</p>
                <h1 class="hw-game-title">{{ @$data['title'] }}</h1>
                <p class="hw-game-lead">
                    Filter down to a course, a task type, or one student — every chart below only ever compares a student to their own earlier scores, never to a classmate.
                </p>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ @$data['title'] }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="table-content table-basic mt-20">
        <div class="card ot-card hw-mission-panel">
            <div class="card-header">
                <span class="hw-section-chip"><i class="fa-solid fa-crosshairs"></i> Stage 1</span>
                <h4 class="hw-mission-title mb-0">{{ ___('common.filter') }}</h4>
                <p class="hw-mission-desc">Choose category and course — then task type and student (optional) — then Deploy.</p>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-6 col-md-6 col-xl-3">
                        <label class="filter-label" for="pp-category">Category</label>
                        <select id="pp-category" name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            @foreach ($data['categories'] as $cat)
                                <option value="{{ $cat->id }}" {{ (int) $data['categoryId'] === (int) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-6 col-xl-3">
                        <label class="filter-label" for="pp-course">Course</label>
                        <select id="pp-course" name="program" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Courses</option>
                            @foreach ($data['courseOptions'] as $p)
                                <option value="{{ $p->id }}" {{ (int) $data['programId'] === (int) $p->id ? 'selected' : '' }}>{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-6 col-xl-3">
                        <label class="filter-label" for="pp-task-type">Task type</label>
                        <select id="pp-task-type" name="task_type" class="form-select form-select-sm">
                            <option value="">All Types</option>
                            <option value="quiz" {{ $data['taskType'] === 'quiz' ? 'selected' : '' }}>Quiz</option>
                            <option value="project" {{ $data['taskType'] === 'project' ? 'selected' : '' }}>Project</option>
                            <option value="worksheet" {{ $data['taskType'] === 'worksheet' ? 'selected' : '' }}>Worksheet</option>
                            <option value="assignment" {{ $data['taskType'] === 'assignment' ? 'selected' : '' }}>Assignment</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-6 col-xl-3">
                        <label class="filter-label" for="pp-student">Student</label>
                        <select id="pp-student" name="student" class="form-select form-select-sm" {{ $data['studentsForProgram']->isEmpty() ? 'disabled' : '' }}>
                            <option value="">All Students</option>
                            @foreach ($data['studentsForProgram'] as $s)
                                <option value="{{ $s['id'] }}" {{ (int) $data['studentId'] === (int) $s['id'] ? 'selected' : '' }}>{{ $s['name'] }}</option>
                            @endforeach
                        </select>
                        @if ($data['studentsForProgram']->isEmpty())
                            <small class="text-muted">Pick a course first</small>
                        @endif
                    </div>
                    <div class="col-12 d-flex gap-2 justify-content-end">
                        <button type="submit" class="btn ot-btn-primary hw-btn-deploy" title="{{ ___('common.submit') }}">
                            <i class="fa-solid fa-rocket me-1"></i>Deploy
                        </button>
                        @if ($data['categoryId'] || $data['programId'])
                            <a href="{{ route('program-class-progress.index') }}" class="btn btn-outline-secondary hw-btn-reset" title="{{ ___('common.reset') }}"><i class="fa-solid fa-rotate-left"></i></a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if (!$data['selectedProgram'])
        <div class="card ot-card mt-20">
            <div class="card-body text-center text-muted py-5">
                <i class="fa-solid fa-wand-magic-sparkles me-2"></i>
                Choose a course above and hit <strong>Deploy</strong> to load its progress report.
            </div>
        </div>
    @elseif ($data['report']['mode'] === 'individual')
        @php($r = $data['report'])
        @php($statusMeta = [
            'ahead'         => ['label' => 'Ahead of own pace', 'color' => '#16a34a', 'soft' => '#e8f8ee'],
            'on_track'      => ['label' => 'On track',          'color' => '#2563eb', 'soft' => '#eaf2fe'],
            'needs_support' => ['label' => 'Could use support', 'color' => '#b45309', 'soft' => '#fdf0dc'],
            'baseline'      => ['label' => 'Building a baseline', 'color' => '#5b6472', 'soft' => '#f1f2f5'],
        ])
        <div class="card ot-card mt-20">
            <div class="card-body">
                <a href="{{ route('program-class-progress.index', array_filter(['category' => $data['categoryId'], 'program' => $data['programId'], 'task_type' => $data['taskType']])) }}" class="pp-back-link">&larr; Back to whole class</a>
                <div class="d-flex align-items-center flex-wrap gap-2 mt-2 mb-2">
                    <h4 class="mb-0">👤 {{ $r['student']->full_name }} — own progress in {{ $data['selectedProgram']->title }}</h4>
                    <span class="pp-status-pill" style="background: {{ $statusMeta[$r['status']]['soft'] }}; color: {{ $statusMeta[$r['status']]['color'] }};">● {{ $statusMeta[$r['status']]['label'] }}</span>
                </div>

                @if (empty($r['scores']))
                    <p class="text-secondary mb-0" style="font-size: 13px;">No graded work yet for this student{{ $data['taskType'] ? ' on ' . $data['taskType'] . ' items' : '' }}.</p>
                @else
                    <div style="height: 220px;"><canvas id="pp-individual-chart"></canvas></div>
                    <div class="pp-chart-legend">
                        <span><i style="background:#0097b2;"></i>Score per lesson</span>
                        @if ($r['band'])<span><i style="background:rgba(0,151,178,.18);"></i>Their own expected range</span>@endif
                    </div>
                    @if ($r['delta'] !== null)
                        <p class="mt-2 mb-0" style="font-size: 13px; color: #5b6472;">
                            Started at {{ $r['scores'][0] }}%, now at {{ end($r['scores']) }}%
                            — {{ $r['delta'] >= 0 ? 'up' : 'down' }} {{ abs($r['delta']) }} points since their first graded lesson here.
                        </p>
                    @endif

                    <table class="table table-sm mt-3 mb-0">
                        <thead><tr><th>Lesson</th><th>Score</th></tr></thead>
                        <tbody>
                            @foreach ($r['labels'] as $i => $label)
                                <tr><td>{{ $label }}</td><td>{{ $r['scores'][$i] }}%</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        @if (!empty($r['scores']))
            @push('script')
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
            <script>
            (function () {
                var canvas = document.getElementById('pp-individual-chart');
                if (!canvas || typeof Chart === 'undefined') return;
                var labels = @json($r['labels']);
                var scores = @json($r['scores']);
                var band   = @json($r['band']);
                var datasets = [];
                if (band) {
                    datasets.push({ data: labels.map(function(){return band[0];}), borderWidth: 0, pointRadius: 0, fill: false });
                    datasets.push({ data: labels.map(function(){return band[1];}), borderWidth: 0, pointRadius: 0, backgroundColor: 'rgba(0,151,178,0.12)', fill: '-1' });
                }
                datasets.push({ data: scores, borderColor: '#0097b2', backgroundColor: '#0097b2', pointRadius: 4, borderWidth: 3, tension: .3, fill: false });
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
    @else
        @php($r = $data['report'])
        @php($total = $r['students']->count())
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <div class="card ot-card h-100"><div class="card-body text-center">
                    <div class="pp-stat-label">Enrolled</div>
                    <div class="pp-stat-value">{{ $total }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card ot-card h-100"><div class="card-body text-center">
                    <div class="pp-stat-label">Avg. improvement (self vs. self)</div>
                    <div class="pp-stat-value">{{ $r['avgImprovement'] === null ? '—' : (($r['avgImprovement'] >= 0 ? '+' : '') . $r['avgImprovement'] . ' pts') }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card ot-card h-100"><div class="card-body text-center">
                    <div class="pp-stat-label">Lessons tracked</div>
                    <div class="pp-stat-value">{{ count($r['lessonRows']) }}</div>
                </div></div>
            </div>
        </div>

        <div class="card ot-card mt-20">
            <div class="card-body">
                <p class="pp-section-label">Where the class is sitting (vs. each student's own pace — never vs. each other)</p>
                @if ($total === 0)
                    <p class="text-secondary mb-0" style="font-size: 13px;">No students enrolled in this course yet.</p>
                @else
                    @php($parts = [
                        ['ahead', '#16a34a', 'ahead of their own pace'],
                        ['on_track', '#2563eb', 'on track'],
                        ['needs_support', '#b45309', 'could use support'],
                        ['baseline', '#5b6472', 'building a baseline'],
                    ])
                    <div class="pp-segbar">
                        @foreach ($parts as [$key, $color, $label])
                            @php($n = $r['counts'][$key] ?? 0)
                            @if ($n > 0)
                                <div class="pp-segbar-part" style="width: {{ round($n / $total * 100, 2) }}%; background: {{ $color }};">{{ $n }}</div>
                            @endif
                        @endforeach
                    </div>
                    <ul class="pp-seglegend">
                        @foreach ($parts as [$key, $color, $label])
                            <li><span class="pp-dot" style="background: {{ $color }};"></span>{{ $r['counts'][$key] ?? 0 }} {{ $label }}</li>
                        @endforeach
                    </ul>

                    <p class="pp-section-label mt-3">Every student, alphabetically (never sorted by score)</p>
                    <div class="pp-grid">
                        @foreach ($r['students'] as $student)
                            @php($st = $r['studentStatus'][$student->id] ?? 'baseline')
                            @php($color = ['ahead' => '#86e0ad', 'on_track' => '#9dc6fb', 'needs_support' => '#fbcf8d', 'baseline' => '#e1e3e8'][$st])
                            <a class="pp-sq" style="background: {{ $color }};" title="{{ $student->full_name }}"
                               href="{{ route('program-class-progress.index', array_filter(['category' => $data['categoryId'], 'program' => $data['programId'], 'task_type' => $data['taskType'], 'student' => $student->id])) }}"></a>
                        @endforeach
                    </div>
                    <p class="text-secondary mt-2" style="font-size: 12px;">Click any square to open that student's own report.</p>
                @endif
            </div>
        </div>

        @if (!empty($r['lessonRows']))
            <div class="card ot-card mt-20">
                <div class="card-body">
                    <p class="pp-section-label">Class-wide trend</p>
                    <div style="height: 220px;"><canvas id="pp-class-chart"></canvas></div>
                </div>
            </div>

            <div class="table-content table-basic mt-20">
                <div class="card ot-card">
                    <div class="table-responsive">
                        <table class="table table-bordered religion-table mb-0">
                            <thead><tr><th>#</th><th>Lesson</th><th>Graded</th><th>Average</th></tr></thead>
                            <tbody>
                                @foreach ($r['lessonRows'] as $i => $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td>{{ $row['class']->title }}</td>
                                        <td>{{ $row['graded'] }}/{{ $row['total'] }}</td>
                                        <td>{{ $row['avgPct'] === null ? '—' : $row['avgPct'] . '%' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @push('script')
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
            <script>
            (function () {
                var canvas = document.getElementById('pp-class-chart');
                if (!canvas || typeof Chart === 'undefined') return;
                var rows = @json(array_map(fn ($row) => ['label' => $row['label'], 'avgPct' => $row['avgPct']], $r['lessonRows']));
                new Chart(canvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: rows.map(function(r){return r.label;}),
                        datasets: [{ data: rows.map(function(r){return r.avgPct;}), borderColor: '#0097b2', backgroundColor: 'rgba(0,151,178,0.08)', pointRadius: 3, borderWidth: 2.5, tension: .3, fill: true, spanGaps: true }]
                    },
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
    @endif
</div>
@endsection

@push('css')
<style>
    .pp-stat-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin-bottom: 0.35rem; }
    .pp-stat-value { font-size: 1.4rem; font-weight: 800; color: #0f172a; }
    .pp-section-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.6rem; }
    .pp-segbar { display: flex; height: 26px; border-radius: 999px; overflow: hidden; background: #f1f3f6; margin-bottom: 0.6rem; }
    .pp-segbar-part { display: flex; align-items: center; justify-content: center; color: #fff; font-size: 11px; font-weight: 700; }
    .pp-seglegend { list-style: none; display: flex; gap: 16px; flex-wrap: wrap; margin: 0; padding: 0; font-size: 12px; color: #5b6472; }
    .pp-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; }
    .pp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(26px, 1fr)); gap: 6px; max-width: 560px; }
    .pp-sq { display: block; width: 100%; aspect-ratio: 1; border-radius: 6px; border: 2px solid transparent; }
    .pp-sq:hover { border-color: #1f2430; }
    .pp-status-pill { font-size: 11px; font-weight: 700; padding: 4px 11px; border-radius: 20px; }
    .pp-chart-legend { display: flex; gap: 16px; font-size: 11px; color: #5b6472; margin-top: 8px; }
    .pp-chart-legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; margin-right: 4px; }
    .pp-back-link { font-size: 12.5px; font-weight: 700; color: #0097b2; text-decoration: none; }
</style>
@endpush
