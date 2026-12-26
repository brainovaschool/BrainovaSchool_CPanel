{{--
    Learning Hub's single "Progress" tab - the surviving one of the app's
    two former Progress Reports builds (the other lived per-category, e.g.
    core-academics/progress-report, via class-content/_progress-report-block.
    blade.php). Keeps that build's clearer stat cards/activity feed/scores
    table (ported below, same .cc-pr-*/.cc-cd-card class names) and adds
    this page's own category -> course -> task-type -> student filter plus
    its per-student drill-down trend chart, which the category build never
    had. See ProgramClassMarkRepository::progressReport() for the merged
    data this reads, and the [[class-content-release-toggle]] memory for
    why. Grading itself (entering marks) stays a separate page, linked from
    here - see program-class.grade.edit.
--}}
@extends('backend.master')
@section('title') {{ @$data['title'] }} @endsection

@section('content')
<div class="page-content">

    <div class="cc-cd-card cc-pr-hero">
        <h1 class="cc-pr-hero-title">{{ @$data['title'] }}</h1>
        <p class="text-secondary mb-2" style="font-size: 13px;">
            Filter down to a course, a task type, or one student — every chart below only ever compares a student to their own earlier scores, never to a classmate.
        </p>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ @$data['title'] }}</li>
            </ol>
        </nav>
    </div>

    <div class="cc-cd-card mt-20">
        <p class="cc-cd-label">Filter</p>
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
                    <option value="worksheet" {{ $data['taskType'] === 'worksheet' ? 'selected' : '' }}>Worksheet (Classwork)</option>
                    <option value="assignment" {{ $data['taskType'] === 'assignment' ? 'selected' : '' }}>Assignment (Homework)</option>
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
                <button type="submit" class="btn ot-btn-primary" title="{{ ___('common.submit') }}">Apply</button>
                @if ($data['categoryId'] || $data['programId'])
                    <a href="{{ route('program-class-progress.index') }}" class="btn btn-outline-secondary" title="{{ ___('common.reset') }}"><i class="fa-solid fa-rotate-left"></i></a>
                @endif
            </div>
        </form>
    </div>

    @if (!$data['selectedProgram'])
        <div class="cc-cd-card mt-20">
            <p class="text-secondary mb-0 text-center py-4" style="font-size: 13px;">
                Choose a course above and hit <strong>Apply</strong> to load its progress report.
            </p>
        </div>
    @elseif ($data['report']['mode'] === 'individual')
        @php($r = $data['report'])
        @php($statusMeta = [
            'ahead'         => ['label' => 'Ahead of own pace', 'color' => '#16a34a', 'soft' => '#e8f8ee'],
            'on_track'      => ['label' => 'On track',          'color' => '#2563eb', 'soft' => '#eaf2fe'],
            'needs_support' => ['label' => 'Could use support', 'color' => '#b45309', 'soft' => '#fdf0dc'],
            'baseline'      => ['label' => 'Building a baseline', 'color' => '#5b6472', 'soft' => '#f1f2f5'],
        ])
        <div class="cc-cd-card mt-20">
            <a href="{{ route('program-class-progress.index', array_filter(['category' => $data['categoryId'], 'program' => $data['programId'], 'task_type' => $data['taskType']])) }}" class="cc-pr-lesson-link mb-2 d-inline-block">&larr; Back to whole class</a>
            <div class="d-flex align-items-center flex-wrap gap-2 mt-2 mb-2">
                <h4 class="mb-0">👤 {{ $r['student']->full_name }} — own progress in {{ $data['selectedProgram']->title }}</h4>
                <span class="cc-pr-pill" style="background: {{ $statusMeta[$r['status']]['soft'] }}; color: {{ $statusMeta[$r['status']]['color'] }};">● {{ $statusMeta[$r['status']]['label'] }}</span>
                <a href="{{ route('program-class.grade.edit', $data['selectedProgram']->id) }}?student={{ $r['student']->id }}" class="btn btn-sm ot-btn-primary ms-auto">Grade</a>
            </div>

            @if (empty($r['scores']))
                <p class="text-secondary mb-0" style="font-size: 13px;">No graded work yet for this student{{ $data['taskType'] ? ' on ' . $data['taskType'] . ' items' : '' }}.</p>
            @else
                <div style="height: 220px;"><canvas id="pp-individual-chart"></canvas></div>
                <div class="cc-pr-chart-legend">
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
        @php($statusMeta = [
            'completed'   => ['label' => 'Completed',   'color' => '#0ca30c', 'soft' => '#e3f6e3', 'icon' => 'fa-circle-check'],
            'in_progress' => ['label' => 'In Progress',  'color' => '#c98500', 'soft' => '#fdf0d9', 'icon' => 'fa-hourglass-half'],
            'not_started' => ['label' => 'Not Started',  'color' => '#898781', 'soft' => '#eceae3', 'icon' => 'fa-circle'],
        ])

        <div class="cc-pr-cards mt-20">
            <div class="cc-pr-stat">
                <span class="cc-pr-stat-icon cc-pr-stat-icon--violet"><i class="fa-solid fa-graduation-cap"></i></span>
                <p class="cc-pr-stat-label">Class Average</p>
                <p class="cc-pr-stat-value">{{ $r['classAvgPct'] !== null ? $r['classAvgPct'] . '%' : '—' }}</p>
            </div>
            <div class="cc-pr-stat">
                <span class="cc-pr-stat-icon cc-pr-stat-icon--teal"><i class="fa-solid fa-users"></i></span>
                <p class="cc-pr-stat-label">Enrolled Students</p>
                <p class="cc-pr-stat-value">{{ $total }}</p>
            </div>
            <div class="cc-pr-stat">
                <span class="cc-pr-stat-icon cc-pr-stat-icon--orange"><i class="fa-solid fa-upload"></i></span>
                <p class="cc-pr-stat-label">Lessons Published</p>
                <p class="cc-pr-stat-value">{{ $r['approvedLessons'] }}/{{ $r['totalLessons'] }}</p>
                @php($lessonPct = $r['totalLessons'] > 0 ? round($r['approvedLessons'] / $r['totalLessons'] * 100) : 0)
                <div class="cc-pr-meter"><div class="cc-pr-meter-fill" style="width: {{ $lessonPct }}%;"></div></div>
            </div>
            <div class="cc-pr-stat">
                <span class="cc-pr-stat-icon cc-pr-stat-icon--green"><i class="fa-solid fa-circle-check"></i></span>
                <p class="cc-pr-stat-label">Lessons Graded</p>
                <p class="cc-pr-stat-value">{{ $r['statusCounts']['completed'] }}/{{ $r['lessonsWithItems'] }}</p>
                @php($gradedPct = $r['lessonsWithItems'] > 0 ? round($r['statusCounts']['completed'] / $r['lessonsWithItems'] * 100) : 0)
                <div class="cc-pr-meter"><div class="cc-pr-meter-fill" style="width: {{ $gradedPct }}%;"></div></div>
            </div>
            <div class="cc-pr-stat">
                <span class="cc-pr-stat-icon cc-pr-stat-icon--pink"><i class="fa-solid fa-trophy"></i></span>
                <p class="cc-pr-stat-label">Items Graded</p>
                <p class="cc-pr-stat-value">{{ $r['totalGraded'] }}/{{ $r['totalSlots'] }}</p>
                @php($itemsPct = $r['totalSlots'] > 0 ? round($r['totalGraded'] / $r['totalSlots'] * 100) : 0)
                <div class="cc-pr-meter"><div class="cc-pr-meter-fill" style="width: {{ $itemsPct }}%;"></div></div>
            </div>
        </div>

        @if ($total === 0)
            <div class="cc-cd-card">
                <p class="text-secondary mb-0" style="font-size: 13px;">No students are enrolled in <strong>{{ $data['selectedProgram']->title }}</strong> yet.</p>
            </div>
        @else
            <div class="cc-pr-charts">
                <div class="cc-cd-card">
                    <p class="cc-cd-label">Overall Performance (graded vs. not)</p>
                    @if ($r['lessonsWithItems'] === 0)
                        <p class="text-secondary mb-0" style="font-size: 13px;">No lesson in this course has a quiz, project, worksheet, or assignment to grade yet.</p>
                    @else
                        @php($statusTotal = max($r['lessonsWithItems'], 1))
                        <div class="cc-pr-segbar">
                            @foreach ($statusMeta as $key => $meta)
                                @php($count = $r['statusCounts'][$key])
                                @if ($count > 0)
                                    <div class="cc-pr-segbar-part" style="width: {{ round($count / $statusTotal * 100, 2) }}%; background: {{ $meta['color'] }};" title="{{ $meta['label'] }}: {{ $count }}">
                                        @if ($count / $statusTotal >= 0.12){{ round($count / $statusTotal * 100) }}%@endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        <ul class="cc-pr-seglegend">
                            @foreach ($statusMeta as $key => $meta)
                                <li><span class="cc-pr-seglegend-dot" style="background: {{ $meta['color'] }};"></span>{{ $meta['label'] }} <strong>{{ $r['statusCounts'][$key] }}</strong></li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="cc-cd-card">
                    <p class="cc-cd-label">Where the class is sitting (vs. each student's own pace)</p>
                    @php($parts = [
                        ['ahead', '#16a34a', 'ahead'],
                        ['on_track', '#2563eb', 'on track'],
                        ['needs_support', '#b45309', 'needs support'],
                        ['baseline', '#5b6472', 'baseline'],
                    ])
                    <div class="cc-pr-segbar">
                        @foreach ($parts as [$key, $color, $label])
                            @php($n = $r['counts'][$key] ?? 0)
                            @if ($n > 0)
                                <div class="cc-pr-segbar-part" style="width: {{ round($n / max($total, 1) * 100, 2) }}%; background: {{ $color }};" title="{{ $n }} {{ $label }}">{{ $n }}</div>
                            @endif
                        @endforeach
                    </div>
                    <ul class="cc-pr-seglegend">
                        @foreach ($parts as [$key, $color, $label])
                            <li><span class="cc-pr-seglegend-dot" style="background: {{ $color }};"></span>{{ $r['counts'][$key] ?? 0 }} {{ $label }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            @if (!empty($r['lessonRows']))
                <div class="cc-cd-card">
                    <p class="cc-cd-label">Course Progress Trend</p>
                    <div style="height: 220px;"><canvas id="pp-class-chart"></canvas></div>
                </div>

                <div class="cc-cd-card">
                    <p class="cc-cd-label">Class-wise progress</p>
                    <div class="table-responsive">
                        <table class="cc-pr-table">
                            <thead><tr><th>Lesson</th><th>Gradable items</th><th>Status</th><th>Performance</th></tr></thead>
                            <tbody>
                                @foreach ($r['lessonRows'] as $row)
                                    @php($meta = $statusMeta[$row['status']])
                                    <tr>
                                        <td>
                                            <a href="{{ route('program-class.grade.edit', $row['class']->program_id) }}" class="cc-pr-lesson-link" title="{{ $row['class']->title }}">{{ $row['label'] }}</a>
                                        </td>
                                        <td>{{ implode(', ', array_map(fn ($i) => $i['title'], $row['items'])) }}</td>
                                        <td><span class="cc-pr-pill" style="background: {{ $meta['soft'] }}; color: {{ $meta['color'] }};"><i class="fa-solid {{ $meta['icon'] }}"></i> {{ $meta['label'] }}</span></td>
                                        <td>
                                            @if ($row['avgPct'] !== null)
                                                <div class="cc-pr-row-meter">
                                                    <div class="cc-pr-meter"><div class="cc-pr-meter-fill" style="width: {{ $row['avgPct'] }}%;"></div></div>
                                                    <span>{{ $row['avgPct'] }}%</span>
                                                </div>
                                            @else
                                                <span class="text-secondary">{{ $row['graded'] }}/{{ $row['total'] }} graded</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="cc-pr-charts">
                <div class="cc-cd-card">
                    <p class="cc-cd-label">Recent Activity</p>
                    @if (empty($r['recentActivity']))
                        <p class="text-secondary mb-0" style="font-size: 13px;">Nothing submitted or graded yet.</p>
                    @else
                        @php($labelByClassId = collect($r['lessonRows'])->mapWithKeys(fn ($row) => [$row['class']->id => $row['label']]))
                        <ul class="cc-pr-activity">
                            @foreach ($r['recentActivity'] as $event)
                                <li>
                                    @if ($event['type'] === 'graded')
                                        <span class="cc-pr-activity-icon cc-pr-activity-icon--good"><i class="fa-solid fa-circle-check"></i></span>
                                        <span class="cc-pr-activity-text">
                                            <strong>{{ $event['student']->full_name }}</strong> was graded {{ $event['marks'] }}{{ $event['maxMarks'] ? '/' . $event['maxMarks'] : '' }} on <em>{{ $event['itemTitle'] }}</em> ({{ $labelByClassId[$event['class']->id] ?? $event['class']->title }})
                                        </span>
                                    @else
                                        <span class="cc-pr-activity-icon cc-pr-activity-icon--neutral"><i class="fa-solid fa-paper-plane"></i></span>
                                        <span class="cc-pr-activity-text">
                                            <strong>{{ $event['student']->full_name }}</strong> submitted <em>{{ $event['itemTitle'] }}</em> ({{ $labelByClassId[$event['class']->id] ?? $event['class']->title }})
                                            <a href="{{ $event['mark']->submissionFileUrl(0) }}" target="_blank" rel="noopener">View &rarr;</a>
                                        </span>
                                    @endif
                                    <span class="cc-pr-activity-time">{{ $event['at']->diffForHumans() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="cc-cd-card">
                    <p class="cc-cd-label">Student scores</p>
                    <div class="table-responsive">
                        <table class="cc-pr-table">
                            <thead><tr><th>Student</th><th>Own pace</th><th>Items graded</th><th>Average</th><th></th></tr></thead>
                            <tbody>
                                {{-- Alphabetical, not ranked by score - a student is judged
                                     against their own earlier work, never a classmate's. --}}
                                @foreach ($r['studentRows'] as $row)
                                    @php($st = $r['studentStatus'][$row['student']->id] ?? 'baseline')
                                    @php($stMeta = ['ahead' => ['Ahead', '#16a34a'], 'on_track' => ['On track', '#2563eb'], 'needs_support' => ['Needs support', '#b45309'], 'baseline' => ['Baseline', '#5b6472']][$st])
                                    <tr>
                                        <td>
                                            <a href="{{ route('program-class-progress.index', array_filter(['category' => $data['categoryId'], 'program' => $data['programId'], 'task_type' => $data['taskType'], 'student' => $row['student']->id])) }}">
                                                {{ $row['student']->full_name }}
                                            </a>
                                        </td>
                                        <td><span style="color: {{ $stMeta[1] }}; font-size: 0.78rem; font-weight: 700;">{{ $stMeta[0] }}</span></td>
                                        <td>{{ $row['graded'] }}</td>
                                        <td>{{ $row['pct'] !== null ? $row['pct'] . '%' : '—' }}</td>
                                        <td><a href="{{ route('program-class.grade.edit', $data['selectedProgram']->id) }}?student={{ $row['student']->id }}" class="cc-pr-lesson-link">Grade</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if (!empty($r['lessonRows']))
            @push('script')
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
            <script>
            (function () {
                var canvas = document.getElementById('pp-class-chart');
                if (!canvas || typeof Chart === 'undefined') return;
                var lessonTitles = @json(array_map(fn ($row) => $row['class']->title, $r['lessonRows']));
                new Chart(canvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: @json(array_map(fn ($row) => $row['label'], $r['lessonRows'])),
                        datasets: [{
                            data: @json(array_map(fn ($row) => $row['avgPct'], $r['lessonRows'])),
                            borderColor: '#0097b2', backgroundColor: 'rgba(0,151,178,0.08)',
                            pointRadius: 3, borderWidth: 2.5, tension: .3, fill: true, spanGaps: true
                        }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { callbacks: {
                                title: function (items) { return lessonTitles[items[0].dataIndex] || items[0].label; },
                                label: function (item) { return 'Average: ' + item.formattedValue + '%'; }
                            } }
                        },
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
    .cc-pr-hero-title { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-bottom: 0.3rem; }
    .cc-cd-card {
        background: linear-gradient(145deg, #ffffff 0%, var(--bn-primary-tint-1, #f0f9ff) 100%);
        border: 1px solid var(--bn-primary-tint-border, rgba(147, 197, 253, 0.45));
        border-radius: 20px; padding: 1.25rem 1.5rem; margin-bottom: 1rem;
        box-shadow: 0 4px 14px rgba(var(--bn-turquoise-rgb, 37, 99, 235), 0.05);
    }
    .cc-cd-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.6rem; }
    .cc-pr-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
    .cc-pr-stat {
        background: linear-gradient(145deg, #ffffff 0%, var(--bn-primary-tint-1, #f0f9ff) 100%);
        border: 1px solid var(--bn-primary-tint-border, rgba(147, 197, 253, 0.45));
        border-radius: 16px; padding: 1rem 1.1rem; position: relative;
        box-shadow: 0 4px 14px rgba(var(--bn-turquoise-rgb, 37, 99, 235), 0.05);
    }
    .cc-pr-stat-icon { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; font-size: 0.95rem; margin-bottom: 0.6rem; }
    .cc-pr-stat-icon--violet { background: #ece4fd; color: #6250d6; }
    .cc-pr-stat-icon--teal { background: #e1f6fa; color: #0097b2; }
    .cc-pr-stat-icon--orange { background: #fde8e0; color: #c2410c; }
    .cc-pr-stat-icon--pink { background: #fce7f3; color: #be185d; }
    .cc-pr-stat-icon--green { background: #e3f6e3; color: #0ca30c; }
    .cc-pr-stat-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.35rem; }
    .cc-pr-stat-value { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0 0 0.4rem; }
    .cc-pr-meter { height: 6px; border-radius: 999px; background: #e1f6fa; overflow: hidden; }
    .cc-pr-meter-fill { height: 100%; border-radius: 999px; background: #0097b2; }
    .cc-pr-charts { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1rem; align-items: stretch; }
    .cc-pr-charts .cc-cd-card { margin-bottom: 0; }
    .cc-pr-segbar { display: flex; height: 28px; border-radius: 999px; overflow: hidden; background: #f1f3f6; margin-bottom: 0.75rem; }
    .cc-pr-segbar-part { display: flex; align-items: center; justify-content: center; color: #fff; font-size: 0.72rem; font-weight: 700; border-right: 2px solid #fff; }
    .cc-pr-segbar-part:last-child { border-right: none; }
    .cc-pr-seglegend { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; gap: 0.9rem; font-size: 0.82rem; color: #475569; }
    .cc-pr-seglegend-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 0.4rem; }
    .cc-pr-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .cc-pr-table th { text-align: left; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: #8b93a3; padding: 0.6rem; border-bottom: 2px solid var(--ot-border-basic-table, #e4e7ec); }
    .cc-pr-table td { padding: 0.65rem 0.6rem; border-bottom: 1px solid #e4e7ec; color: #334155; }
    .cc-pr-lesson-link { display: inline-block; font-size: 0.78rem; font-weight: 800; color: #0097b2; background: #e1f6fa; border-radius: 999px; padding: 0.15rem 0.65rem; text-decoration: none; }
    .cc-pr-lesson-link:hover { background: #cdeef5; text-decoration: none; }
    .cc-pr-table tbody tr:last-child td { border-bottom: none; }
    .cc-pr-table tbody tr:nth-child(even) { background: #f8f9fb; }
    .cc-pr-pill { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.72rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: 999px; }
    .cc-pr-row-meter { display: flex; align-items: center; gap: 0.5rem; min-width: 120px; }
    .cc-pr-row-meter .cc-pr-meter { flex: 1; }
    .cc-pr-row-meter span { font-size: 0.78rem; font-weight: 700; color: #334155; white-space: nowrap; }
    .cc-pr-activity { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
    .cc-pr-activity li { display: flex; align-items: flex-start; gap: 0.6rem; padding: 0.6rem 0; border-bottom: 1px solid #f1f3f6; }
    .cc-pr-activity li:last-child { border-bottom: none; padding-bottom: 0; }
    .cc-pr-activity li:first-child { padding-top: 0; }
    .cc-pr-activity-icon { display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 50%; flex-shrink: 0; font-size: 0.75rem; margin-top: 0.1rem; }
    .cc-pr-activity-icon--good { background: #e3f6e3; color: #0ca30c; }
    .cc-pr-activity-icon--neutral { background: #eceae3; color: #898781; }
    .cc-pr-activity-text { flex: 1; font-size: 0.85rem; color: #334155; line-height: 1.5; }
    .cc-pr-activity-time { font-size: 0.74rem; color: #8b93a3; white-space: nowrap; margin-top: 0.15rem; }
    .cc-pr-chart-legend { display: flex; gap: 16px; font-size: 11px; color: #5b6472; margin-top: 8px; }
    .cc-pr-chart-legend i { width: 12px; height: 12px; border-radius: 3px; display: inline-block; margin-right: 4px; }
</style>
@endpush
