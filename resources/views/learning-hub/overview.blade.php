@extends('backend.master')
@section('title')
    {{ $data['title'] }}
@endsection
@section('content')
    <div class="page-content">

        <div class="page-header">
            <div class="row">
                <div class="col-sm-6">
                    <h4 class="bradecrumb-title mb-1">Learning Hub</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item">Overview</li>
                    </ol>
                </div>
            </div>
        </div>

        @php($cat = $data['selectedCategory'] ?? null)
        <div class="lh-overview-page">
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
                <a href="{{ route('learning-hub.overview') }}" class="lh-bullet {{ !$data['selectedKey'] ? 'lh-bullet--active' : '' }}">All Programs</a>
                @foreach ($data['categories'] as $key => $cat)
                    <a href="{{ route('learning-hub.overview', ['category' => $key]) }}" class="lh-bullet {{ $data['selectedKey'] === $key ? 'lh-bullet--active' : '' }}">{{ $cat->name }}</a>
                @endforeach
            </div>

            <div class="lh-featured">
                <div class="lh-featured-head">
                    <span class="lh-section-chip"><i class="fa-solid fa-book-open"></i> Courses</span>
                    <h4>Featured Courses</h4>
                    <p class="lh-featured-sub">Check the details of any course below and enroll your child.</p>
                </div>
                @if ($data['programs']->isEmpty())
                    <p class="text-secondary mb-0" style="font-size: 13px;">No courses in this category yet - add one under Website Setup &rarr; Course Catalogue &rarr; Program.</p>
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
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@400;500;600;700&display=swap">
<style>
    {{-- Same visual language as the 4 category Overview pages this
         replaces (core-academics/overview.blade.php etc.), under its own
         .lh-* names since it's a new, separate page. --}}
    .lh-overview-page {
        font-family: "DM Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        background: linear-gradient(180deg, #f8fafc 0%, #eff6ff 40%, #f8fbff 100%);
        padding: 1.1rem 1.1rem 1.5rem;
        border-radius: 18px;
    }
    .lh-hero {
        position: relative;
        overflow: hidden;
        background: linear-gradient(125deg, var(--bn-primary-tint-1, #dbeafe) 0%, var(--bn-primary-tint-2, #e0f2fe) 25%, #f0f9ff 55%, #ffffff 100%);
        border: 1px solid var(--bn-primary-tint-border, rgba(147, 197, 253, 0.55));
        border-radius: 18px;
        padding: 2rem 2.25rem;
        margin-bottom: 1.1rem;
        box-shadow: 0 8px 28px rgba(var(--bn-turquoise-rgb, 56, 189, 248), 0.12);
    }
    .lh-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: linear-gradient(90deg, rgba(14, 165, 233, 0.15), rgba(59, 130, 246, 0.12));
        border: 1px solid rgba(56, 189, 248, 0.35);
        color: #0369a1;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        margin-bottom: 1.1rem;
    }
    .lh-hero h2 {
        font-family: "Libre Baskerville", serif;
        font-size: clamp(1.5rem, 3vw, 2.1rem);
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.01em;
        margin: 0 0 0.6rem;
        line-height: 1.25;
    }
    .lh-hero p { font-size: 1rem; color: #64748b; margin: 0; max-width: 48rem; line-height: 1.6; }
    .lh-hero-grid { display: flex; align-items: stretch; gap: 2.5rem; flex-wrap: wrap; }
    .lh-hero-eyebrow {
        font-size: 0.75rem; letter-spacing: 0.12em; text-transform: uppercase; font-weight: 700;
        color: #0ea5e9; margin: 0 0 0.5rem;
    }
    .lh-hero-copy { flex: 1 1 auto; min-width: 0; }
    .lh-hero-art { flex: 0 0 42%; max-width: 460px; width: 100%; min-height: 140px; }
    .lh-hero-art img { display: block; width: 100%; height: 100%; object-fit: contain; border-radius: 14px; }

    .lh-bullets { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1.1rem; }
    .lh-bullet {
        display: inline-block;
        font-size: 0.88rem;
        font-weight: 700;
        color: #0369a1;
        background: #ffffff;
        border: 1px solid rgba(147, 197, 253, 0.55);
        padding: 0.5rem 1.1rem;
        border-radius: 999px;
        text-decoration: none;
        transition: background .15s ease, color .15s ease;
    }
    .lh-bullet:hover { background: #f0f9ff; color: #0369a1; }
    .lh-bullet--active { background: #0369a1; border-color: #0369a1; color: #ffffff; }
    .lh-bullet--active:hover { color: #ffffff; }

    .lh-featured {
        background: linear-gradient(168deg, #eff6ff 0%, var(--bn-primary-tint-1, #dbeafe) 20%, var(--bn-primary-tint-2, #e0f2fe) 45%, #f8fafc 85%, #ffffff 100%);
        border: 1px solid var(--bn-primary-tint-border, rgba(147, 197, 253, 0.5));
        border-radius: 18px;
        padding: 1.5rem 1.75rem;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.85), 0 10px 28px rgba(var(--bn-turquoise-rgb, 37, 99, 235), 0.08);
    }
    .lh-featured-head { margin-bottom: 1.1rem; }
    .lh-section-chip {
        display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.65rem; font-weight: 800;
        letter-spacing: 0.1em; text-transform: uppercase; color: #0369a1; background: rgba(224, 242, 254, 0.9);
        border: 1px solid rgba(125, 211, 252, 0.5); padding: 0.25rem 0.55rem; border-radius: 999px; margin-bottom: 0.4rem;
    }
    .lh-featured-head h4 { margin: 0 0 0.3rem; font-size: 1.2rem; font-weight: 800; color: #0f172a; }
    .lh-featured-sub { margin: 0; font-size: 0.88rem; color: #64748b; }
    .lh-course-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
    .lh-course-card {
        display: block;
        background: linear-gradient(145deg, #ffffff 0%, #f0f9ff 100%);
        border: 1px solid rgba(147, 197, 253, 0.45);
        border-radius: 14px;
        overflow: hidden;
        text-decoration: none;
        color: inherit;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.05);
        transition: box-shadow .15s ease, transform .15s ease;
    }
    .lh-course-card:hover { box-shadow: 0 12px 28px rgba(14, 165, 233, 0.16); transform: translateY(-2px); color: inherit; }
    .lh-course-card-media { height: 110px; background: #e0f2fe; display: flex; align-items: center; justify-content: center; }
    .lh-course-card-media img { width: 100%; height: 100%; object-fit: cover; }
    .lh-course-card-body { padding: 0.85rem 1rem 1rem; }
    .lh-course-category {
        display: inline-block; font-size: 0.68rem; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase;
        color: #0369a1; background: rgba(224, 242, 254, 0.9); border: 1px solid rgba(125, 211, 252, 0.5);
        padding: 0.15rem 0.5rem; border-radius: 999px; margin-bottom: 0.45rem;
    }
    .lh-course-card-body h5 { font-size: 0.95rem; font-weight: 700; margin: 0 0 0.4rem; color: #0f172a; }
    .lh-course-meta { font-size: 0.82rem; color: #8b93a3; margin: 0 0 0.5rem; }
    .lh-course-pills { display: flex; flex-wrap: wrap; gap: 0.4rem; }
    .lh-course-badge {
        display: inline-block; font-size: 0.72rem; font-weight: 800; letter-spacing: 0.02em;
        background: rgba(224, 242, 254, 0.9); color: #0369a1; border: 1px solid rgba(125, 211, 252, 0.5);
        padding: 0.2rem 0.65rem; border-radius: 999px;
    }
    .lh-status-pill { display: inline-block; font-size: 0.72rem; font-weight: 700; padding: 0.2rem 0.65rem; border-radius: 999px; }
    .lh-status-pill--ongoing { background: #dcfce7; color: #15803d; }
    .lh-status-pill--upcoming { background: #dbeafe; color: #1d4ed8; }
    .lh-status-pill--coming_soon { background: #f1f5f9; color: #64748b; }
    .lh-status-pill--enrolling { background: #ece4fd; color: #5e17eb; }

    @media (max-width: 767px) {
        .lh-overview-page { padding: 0.75rem 0.75rem 1.25rem; }
        .lh-hero { padding: 1.5rem; }
    }
</style>
@endpush
