@extends('student-panel.partials.master')

@section('title')
{{ $data['title'] }}
@endsection

@section('content')
<div class="page-content">
    <div class="lh-overview-page">
        <div class="lh-hero">
            <span class="lh-hero-badge">Courses</span>
            <h2>Your Courses</h2>
            <p>Every course you're enrolled in - open its Course Details or its Progress &amp; Report.</p>
        </div>

        @if ($data['byCategory']->isEmpty())
            <div class="lh-featured">
                <p class="text-secondary mb-0" style="font-size: 13px;">You're not enrolled in any course yet.</p>
            </div>
        @else
            @foreach ($data['byCategory'] as $categoryName => $courses)
                <div class="lhc-category-label">{{ $categoryName }}</div>
                <div class="lhc-course-grid">
                    @foreach ($courses as $c)
                        @php($p = $c['program'])
                        <div class="lhc-course-card">
                            <div class="lhc-course-card-media">
                                @if ($p->image)
                                    <img src="{{ $p->image }}" alt="{{ $p->title }}">
                                @endif
                            </div>
                            <div class="lhc-course-card-body">
                                <h5>{{ $p->title }}</h5>
                                <p class="lhc-course-meta">
                                    @if ($p->age_range)<span>{{ $p->age_range }}</span>@endif
                                    @if ($p->age_range && $p->lessons) <span>&bull;</span> @endif
                                    @if ($p->lessons)<span>{{ $p->lessons }}</span>@endif
                                </p>
                                <div class="lhc-actions">
                                    <a href="{{ $c['courseDetailsUrl'] }}" class="lhc-btn lhc-btn-primary">Course Details</a>
                                    <a href="{{ $c['progressUrl'] }}" class="lhc-btn lhc-btn-outline">Progress &amp; Report</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&display=swap">
<style>
    {{-- Reuses the .lh-hero look from learning-hub-overview.blade.php, and
         a new .lhc-* course grid since each card here needs 2 action
         buttons instead of being itself a link to the public site. --}}
    .lh-overview-page { font-family: "DM Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
    .lh-hero {
        background: #ffffff;
        border: 1px solid var(--ot-border-basic-table, #e4e7ec);
        border-radius: 20px;
        padding: 2rem 2.25rem;
        margin-bottom: 1.1rem;
    }
    .lh-hero-badge {
        display: inline-block;
        background: #5e17eb;
        color: #fff;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.35rem 1rem;
        border-radius: 999px;
        margin-bottom: 1.1rem;
    }
    .lh-hero h2 { font-family: "Libre Baskerville", serif; font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 700; color: #0f2937; margin: 0 0 0.6rem; line-height: 1.25; }
    .lh-hero p { font-size: 1rem; color: #475569; margin: 0; max-width: 48rem; line-height: 1.6; }

    .lh-featured {
        background: #ffffff;
        border: 1px solid var(--ot-border-basic-table, #e4e7ec);
        border-radius: 20px;
        padding: 1.25rem 1.5rem;
    }

    .lhc-category-label { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #8b93a3; margin: 1.1rem 0 0.6rem; }
    .lhc-course-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
    .lhc-course-card {
        background: #ffffff; border: 1px solid var(--ot-border-basic-table, #edeef1); border-radius: 14px; overflow: hidden;
    }
    .lhc-course-card-media { height: 100px; background: #eef1f6; display: flex; align-items: center; justify-content: center; }
    .lhc-course-card-media img { width: 100%; height: 100%; object-fit: cover; }
    .lhc-course-card-body { padding: 0.85rem 1rem 1rem; }
    .lhc-course-card-body h5 { font-size: 0.95rem; font-weight: 700; margin: 0 0 0.4rem; color: #0f172a; }
    .lhc-course-meta { font-size: 0.82rem; color: #8b93a3; margin: 0 0 0.65rem; display: flex; gap: 0.4rem; }
    .lhc-actions { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    .lhc-btn { font-size: 0.78rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 999px; text-decoration: none; }
    .lhc-btn-primary { background: #5e17eb; color: #fff; }
    .lhc-btn-primary:hover { background: #4c0fc7; color: #fff; }
    .lhc-btn-outline { background: #fff; border: 1px solid #ddd0fb; color: #5e17eb; }
    .lhc-btn-outline:hover { background: #f5f0ff; color: #5e17eb; }
</style>
@endpush
