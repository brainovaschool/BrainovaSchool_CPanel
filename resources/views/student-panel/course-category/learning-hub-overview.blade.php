@extends('student-panel.partials.master')

@section('title')
{{ $data['title'] }}
@endsection

@section('content')
<div class="page-content">
    <div class="lh-overview-page">
        @php($cat = $data['selectedCategory'] ?? null)
        <div class="lh-hero">
            <span class="lh-hero-badge">Overview</span>
            @if ($cat)
                <div class="lh-hero-grid">
                    <div class="lh-hero-copy">
                        @if ($cat->tagline)
                            <p class="lh-hero-eyebrow">{{ $cat->tagline }}</p>
                        @endif
                        <h2>{{ $cat->hero_title ?: $cat->name }}</h2>
                        @if ($cat->hero_subtitle)
                            <p>{{ $cat->hero_subtitle }}</p>
                        @endif
                    </div>
                    @if ($cat->image)
                        <div class="lh-hero-art">
                            <img src="{{ $cat->image }}" alt="">
                        </div>
                    @endif
                </div>
            @else
                <h2>All Courses, One Place</h2>
                <p>Browse every course across Academics Boost, Beyond Academics, Beyond Screens and Homeschooling - pick a category below, or see all of them at once.</p>
            @endif
        </div>

        <div class="lh-bullets">
            <a href="{{ route('student-panel-course.learning-hub-overview') }}" class="lh-bullet {{ !$data['selectedKey'] ? 'lh-bullet--active' : '' }}">All Programs</a>
            @foreach ($data['categories'] as $key => $cat)
                <a href="{{ route('student-panel-course.learning-hub-overview', ['category' => $key]) }}" class="lh-bullet {{ $data['selectedKey'] === $key ? 'lh-bullet--active' : '' }}">{{ $cat->name }}</a>
            @endforeach
        </div>

        <div class="lh-featured">
            <div class="lh-featured-head">
                <h4>Featured Courses</h4>
                <p class="lh-featured-sub">Check the details of any course below and enroll.</p>
            </div>
            @if ($data['programs']->isEmpty())
                <p class="text-secondary mb-0" style="font-size: 13px;">No courses in this category yet.</p>
            @else
                <div class="lh-course-grid">
                    @foreach ($data['programs'] as $program)
                        <a href="{{ route('frontend.course-detail', $program->slug) }}" target="_blank" rel="noopener" class="lh-course-card">
                            <div class="lh-course-card-media">
                                @if ($program->image)
                                    <img src="{{ $program->image }}" alt="{{ $program->title }}">
                                @endif
                            </div>
                            <div class="lh-course-card-body">
                                @if (!$data['selectedKey'] && $program->category?->name)
                                    <span class="lh-course-category">{{ $program->category->name }}</span>
                                @endif
                                <h5>{{ $program->title }}</h5>
                                <p class="lh-course-meta">
                                    @if ($program->age_range)<span>{{ $program->age_range }}</span>@endif
                                    @if ($program->age_range && $program->lessons) <span>&bull;</span> @endif
                                    @if ($program->lessons)<span>{{ $program->lessons }}</span>@endif
                                </p>
                                <div class="lh-course-pills">
                                    @if ($program->badge)
                                        <span class="lh-course-badge">{{ $program->badge }}</span>
                                    @endif
                                    @if ($program->status_label_text)
                                        <span class="lh-status-pill lh-status-pill--{{ $program->status_label }}">{{ $program->status_label_text }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&display=swap">
<style>
    {{-- Same look as each category's own student page (student-panel/
         course-category/overview.blade.php), just under .lh-* names for
         this new, separate page - matches the admin/teacher Learning Hub
         Overview page (resources/views/learning-hub/overview.blade.php). --}}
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
    .lh-hero-grid { display: flex; align-items: stretch; gap: 2.5rem; flex-wrap: wrap; }
    .lh-hero-eyebrow { font-size: 0.75rem; letter-spacing: 0.12em; text-transform: uppercase; font-weight: 700; color: #5e17eb; margin: 0 0 0.5rem; }
    .lh-hero-copy { flex: 1 1 auto; min-width: 0; }
    .lh-hero-art { flex: 0 0 42%; max-width: 460px; width: 100%; min-height: 140px; }
    .lh-hero-art img { display: block; width: 100%; height: 100%; object-fit: contain; border-radius: 14px; }

    .lh-bullets { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1.1rem; }
    .lh-bullet {
        display: inline-block; font-size: 0.88rem; font-weight: 700; color: #5e17eb;
        background: #ffffff; border: 1px solid var(--ot-border-basic-table, #e4e7ec);
        padding: 0.5rem 1.1rem; border-radius: 999px; text-decoration: none;
        transition: background .15s ease, color .15s ease;
    }
    .lh-bullet:hover { background: #f5f0ff; color: #5e17eb; }
    .lh-bullet--active { background: #5e17eb; border-color: #5e17eb; color: #ffffff; }
    .lh-bullet--active:hover { color: #ffffff; }

    .lh-featured {
        background: #ffffff;
        border: 1px solid var(--ot-border-basic-table, #e4e7ec);
        border-radius: 20px;
        padding: 1.25rem 1.5rem;
    }
    .lh-featured-head { margin-bottom: 1.1rem; }
    .lh-featured-head h4 { margin: 0 0 0.3rem; font-size: 1.2rem; font-weight: 800; color: #0f172a; }
    .lh-featured-sub { margin: 0; font-size: 0.88rem; color: #64748b; }
    .lh-course-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
    .lh-course-card {
        display: block; border: 1px solid var(--ot-border-basic-table, #edeef1); border-radius: 14px;
        overflow: hidden; text-decoration: none; color: inherit; transition: box-shadow .15s ease, transform .15s ease;
    }
    .lh-course-card:hover { box-shadow: 0 10px 26px rgba(15, 23, 42, .08); transform: translateY(-2px); color: inherit; }
    .lh-course-card-media { height: 110px; background: #eef1f6; display: flex; align-items: center; justify-content: center; }
    .lh-course-card-media img { width: 100%; height: 100%; object-fit: cover; }
    .lh-course-card-body { padding: 0.85rem 1rem 1rem; }
    .lh-course-category {
        display: inline-block; font-size: 0.68rem; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase;
        color: #5e17eb; background: #f5f0ff; border: 1px solid #ddd0fb;
        padding: 0.15rem 0.5rem; border-radius: 999px; margin-bottom: 0.45rem;
    }
    .lh-course-card-body h5 { font-size: 0.95rem; font-weight: 700; margin: 0 0 0.4rem; color: #0f172a; }
    .lh-course-meta { font-size: 0.82rem; color: #8b93a3; margin: 0 0 0.5rem; display: flex; gap: 0.4rem; }
    .lh-course-pills { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    .lh-course-badge { display: inline-block; font-size: 0.72rem; font-weight: 700; background: #e1f6fa; color: #007585; padding: 0.2rem 0.65rem; border-radius: 999px; }
    .lh-status-pill { display: inline-block; font-size: 0.72rem; font-weight: 700; padding: 0.2rem 0.65rem; border-radius: 999px; }
    .lh-status-pill--ongoing { background: #dcfce7; color: #15803d; }
    .lh-status-pill--upcoming { background: #dbeafe; color: #1d4ed8; }
    .lh-status-pill--coming_soon { background: #f1f5f9; color: #64748b; }
    .lh-status-pill--enrolling { background: #ece4fd; color: #5e17eb; }
</style>
@endpush
