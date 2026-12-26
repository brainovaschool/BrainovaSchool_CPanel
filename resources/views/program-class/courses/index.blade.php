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
                    Every course you teach, in one place — open its Course Details, its Grading, or its Progress Reports.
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

    @if ($data['byCategory']->isEmpty())
        <div class="card ot-card mt-20">
            <div class="card-body text-center text-muted py-5">
                <i class="fa-solid fa-chalkboard me-2"></i>
                You're not assigned to any course yet.
            </div>
        </div>
    @endif

    @foreach ($data['byCategory'] as $categoryName => $courses)
        <div class="pch-category-label mt-20">{{ $categoryName }}</div>
        <div class="row g-3">
            @foreach ($courses as $c)
                @php($p = $c['program'])
                <div class="col-md-6 col-xl-4">
                    <div class="card ot-card h-100 pch-card">
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <h5 class="mb-1">{{ $p->title }}</h5>
                                <div class="d-flex gap-1 flex-shrink-0">
                                    @if (!$p->status && $p->status_label_text)
                                        <span class="pch-status-badge">{{ $p->status_label_text }}</span>
                                    @endif
                                    @if ($c['pendingCount'] > 0)
                                        <span class="pch-pending-badge">{{ $c['pendingCount'] }} pending</span>
                                    @endif
                                </div>
                            </div>
                            <p class="text-secondary mb-2" style="font-size:12px;">{{ \App\Models\WebsiteSetup\Program::COURSE_TYPES[$p->course_type] ?? $p->course_type }}</p>

                            @if ($p->class_days || $p->class_time)
                                @php($pchNext = \App\Support\ProgramSchedule::nextOccurrence($p))
                                <p class="pch-schedule mb-2">
                                    <i class="fa-solid fa-clock"></i>
                                    {{ trim(($p->class_days ?? '') . ($p->class_days && $p->class_time ? ', ' : '') . ($p->class_time ?? '')) }}
                                    @if ($pchNext)
                                        <span class="pch-schedule-next">&middot; next: {{ $pchNext->isToday() ? 'today' : ($pchNext->isTomorrow() ? 'tomorrow' : $pchNext->format('D, d M')) }} {{ $pchNext->format('g:i A') }}</span>
                                    @endif
                                </p>
                            @endif

                            <div class="pch-stats">
                                <div><span class="pch-stat-num">{{ $c['lessonCount'] }}</span><span class="pch-stat-label">Lessons</span></div>
                                <div><span class="pch-stat-num">{{ $c['studentCount'] }}</span><span class="pch-stat-label">Students</span></div>
                            </div>

                            <div class="pch-actions">
                                <a href="{{ $c['courseDetailsUrl'] }}" class="btn ot-btn-primary btn-sm">Open Course</a>
                                <a href="{{ $c['gradingUrl'] }}" class="btn btn-outline-secondary btn-sm">Grade</a>
                                <a href="{{ $c['progressUrl'] }}" class="btn btn-outline-secondary btn-sm">Progress</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>

<style>
    .pch-category-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #8b93a3; margin-bottom: 10px; }
    .pch-card { border-radius: 14px; }
    .pch-pending-badge { flex-shrink: 0; font-size: 11px; font-weight: 700; color: #b45309; background: #fdf0dc; padding: 3px 9px; border-radius: 20px; white-space: nowrap; }
    .pch-status-badge { flex-shrink: 0; font-size: 11px; font-weight: 700; color: #475569; background: #f1f5f9; padding: 3px 9px; border-radius: 20px; white-space: nowrap; }
    .pch-schedule { font-size: 12px; color: #475569; }
    .pch-schedule i { color: var(--bn-turquoise, #0097b2); margin-right: 5px; }
    .pch-schedule-next { font-weight: 600; color: var(--bn-turquoise-text, #007585); }
    .pch-stats { display: flex; gap: 20px; margin-bottom: 14px; }
    .pch-stat-num { display: block; font-size: 16px; font-weight: 800; color: #0f172a; }
    .pch-stat-label { display: block; font-size: 11px; color: #8b93a3; }
    .pch-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
</style>
@endsection
