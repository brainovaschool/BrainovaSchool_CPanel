{{--
    Parent-facing Weekly Report - one consolidated report per CHILD (not
    per-course, unlike Course Details/Progress & Report), covering every
    active course they're enrolled in at once: what was graded in the
    last 7 days, the lowest-scoring of those ("weak areas"), and each
    course's all-time standing so the page isn't empty in a quiet week.

    Expects: $data['students'], $data['student'],
    $data['report'] (CourseCategoryRepository::parentWeeklyReportData()).
--}}
@extends('parent-panel.partials.master')
@section('title')
    {{ @$data['title'] }}
@endsection
@section('content')
<div class="page-content">

    <div class="page-header">
        <div class="row">
            <div class="col-sm-6">
                <h4 class="bradecrumb-title mb-1">{{ $data['title'] }}</h4>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                    <li class="breadcrumb-item">{{ $data['title'] }}</li>
                </ol>
            </div>
        </div>
    </div>

    <div class="card ot-card mb-3">
        <div class="card-body">
            <h6 class="mb-2">Select your child</h6>
            <form action="{{ route('parent-panel-course.search') }}" method="post" id="pwr">
                @csrf
                <input type="hidden" name="student" id="pwr_sel_student">
                <input type="hidden" name="redirect_to" value="weekly-report">

                @if ($data['students']->isNotEmpty())
                    <div class="d-flex gap-2 flex-wrap">
                        @foreach ($data['students'] as $child)
                            <button type="button"
                                class="btn {{ $data['student'] && $data['student']->id == $child->id ? 'ot-btn-primary' : 'btn-outline-secondary' }}"
                                onclick="document.getElementById('pwr_sel_student').value={{ $child->id }};document.getElementById('pwr').submit();">
                                {{ $child->first_name }} {{ $child->last_name }}
                            </button>
                        @endforeach
                    </div>
                @else
                    <p class="text-secondary mb-0">No children are linked to this account. Please contact the school administrator.</p>
                @endif
            </form>
        </div>
    </div>

    @if ($data['student'])
        @php
            $wr = $data['report'];
            $wr_statusCopy = [
                'ahead'         => ['label' => 'Ahead of pace',          'class' => 'pcd-badge-ahead'],
                'on_track'      => ['label' => 'On track',               'class' => 'pcd-badge-track'],
                'needs_support' => ['label' => 'Could use some support', 'class' => 'pcd-badge-support'],
                'baseline'      => ['label' => 'Just getting started',   'class' => 'pcd-badge-baseline'],
            ];
        @endphp

        <div class="cc-cd-card">
            <p class="cc-cd-label">This week</p>
            @if ($wr['weekGradedCount'] === 0)
                <p class="text-secondary mb-0" style="font-size: 15px;">Nothing new was graded for {{ $data['student']->first_name }} in the last 7 days.</p>
            @else
                <div class="cc-pr-cards">
                    <div class="cc-pr-stat">
                        <p class="cc-pr-stat-label">Items Graded</p>
                        <p class="cc-pr-stat-value">{{ $wr['weekGradedCount'] }}</p>
                    </div>
                    <div class="cc-pr-stat">
                        <p class="cc-pr-stat-label">Average Score</p>
                        <p class="cc-pr-stat-value">{{ $wr['weekAvgPct'] }}%</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="cc-cd-card">
            <p class="cc-cd-label">Weak areas this week</p>
            @if (empty($wr['weakAreas']))
                <p class="text-secondary mb-0" style="font-size: 15px;">Nothing to flag this week.</p>
            @else
                <div class="table-responsive">
                    <table class="cc-pr-table">
                        <thead>
                            <tr><th>Course</th><th>Lesson</th><th>Item</th><th>Score</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($wr['weakAreas'] as $row)
                                <tr>
                                    <td>{{ $row['program']->title }}</td>
                                    <td>{{ $row['lesson']->title }}</td>
                                    <td>{{ $row['itemTitle'] }}</td>
                                    <td>
                                        <span class="cc-pr-total">{{ $row['marks'] }}/{{ $row['maxMarks'] }}</span>
                                        <span class="cc-pr-total-pct">{{ $row['pct'] }}%</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <p class="cc-cd-label" style="margin: 1.5rem 0 0.6rem;">Overall performance by course</p>
        @forelse ($wr['programs'] as $block)
            @php
                $overall     = $block['overall'];
                $block_status = $wr_statusCopy[$overall['status']] ?? null;
            @endphp
            <div class="cc-cd-card">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <h6 class="mb-0">{{ $block['program']->title }}</h6>
                    @if ($block_status)
                        <span class="pcd-badge {{ $block_status['class'] }}">{{ $block_status['label'] }}</span>
                    @endif
                </div>

                @if ($overall['totalSlots'] === 0)
                    <p class="text-secondary mb-0" style="font-size: 14px;">No graded work yet for this course.</p>
                @else
                    <p class="mb-0" style="font-size: 14px; color: #334155;">
                        {{ $overall['graded'] }}/{{ $overall['totalSlots'] }} items graded &mdash;
                        average score {{ $overall['pct'] !== null ? $overall['pct'] . '%' : '—' }}
                    </p>
                @endif
            </div>
        @empty
            <div class="cc-cd-card">
                <p class="text-secondary mb-0">{{ $data['student']->first_name }} isn't enrolled in any course yet.</p>
            </div>
        @endforelse
    @endif
</div>
@endsection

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
    .cc-pr-total { font-weight: 700; color: #0f172a; }
    .cc-pr-total-pct { margin-left: 6px; font-weight: 700; color: var(--bn-turquoise-text, #007585); background: rgba(var(--bn-turquoise-rgb, 0, 151, 178), .12); border-radius: 999px; padding: 2px 9px; font-size: 0.78rem; }
    .cc-pr-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .cc-pr-table th { text-align: left; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: #8b93a3; padding: 0.6rem; border-bottom: 2px solid var(--ot-border-basic-table, #e4e7ec); }
    .cc-pr-table td { padding: 0.65rem 0.6rem; border-bottom: 1px solid #e4e7ec; color: #334155; }
    .cc-pr-table tbody tr:last-child td { border-bottom: none; }
    .cc-pr-table tbody tr:nth-child(even) { background: #f8f9fb; }

    .pcd-badge { display: inline-block; font-size: 0.8rem; font-weight: 700; padding: 5px 14px; border-radius: 999px; }
    .pcd-badge-ahead   { background: rgba(16, 185, 129, .12); color: #0f7a5c; }
    .pcd-badge-track   { background: rgba(var(--bn-turquoise-rgb, 0, 151, 178), .12); color: var(--bn-turquoise-text, #007585); }
    .pcd-badge-support { background: rgba(245, 158, 11, .14); color: #92600a; }
    .pcd-badge-baseline{ background: #eef0f3; color: #5b6472; }
</style>
@endpush
