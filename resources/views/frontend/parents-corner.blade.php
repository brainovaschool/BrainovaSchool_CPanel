@extends('frontend.master')
@section('title')
    Parents Corner
@endsection
@section('meta_description')
    Parents Corner — study tips, parenting guidance and smart learning solutions from Brainova's guides, Professor Khan & Nova.
@endsection

@section('main')

@php
    $bnKhan = public_path('frontend/img/guides/khan.png');
    $bnNova = public_path('frontend/img/guides/nova.png');
    $bnHasGuides = is_file($bnKhan) && is_file($bnNova);
@endphp

<div class="breadcrumb_area">
    <div class="container">
        <div class="breadcam_wrap text-center">
            <h3>Parents Corner</h3>
            <div class="custom_breadcam">
                <a href="{{ url('/') }}" class="breadcrumb-item">{{ ___('frontend.home') }}</a>
                <a href="#" class="breadcrumb-item">Parents Corner</a>
            </div>
        </div>
    </div>
</div>

@if ($bnHasGuides)
<section class="bn-home-section bn-mascots">
    <div class="container">
        <div class="bn-home-head">
            <p class="bn-eyebrow">Meet your guides</p>
            <h2>Professor Khan &amp; Nova</h2>
            <p>Two friendly guides for the grown-ups &mdash; sharing study tips, parenting guidance and
            smart learning solutions to support your child outside the classroom too.</p>
        </div>

        <div class="bn-mascots-grid">
            <article class="bn-mascot bn-mascot--khan">
                <div class="bn-mascot__art">
                    <img src="{{ global_asset('frontend') }}/img/guides/khan.png" alt="Professor Khan, Brainova's Parents Corner guide" loading="lazy">
                </div>
                <div class="bn-mascot__body">
                    <h3>Professor Khan</h3>
                    <p>The wise, warm professor who breaks down the learning science into plain,
                    practical advice &mdash; the person parents turn to for study tips that actually work.</p>
                </div>
            </article>

            <article class="bn-mascot bn-mascot--nova">
                <div class="bn-mascot__art">
                    <img src="{{ global_asset('frontend') }}/img/guides/nova.png" alt="Nova, Brainova's Parents Corner guide" loading="lazy">
                </div>
                <div class="bn-mascot__body">
                    <h3>Nova</h3>
                    <p>The thoughtful, encouraging guide for the parenting side of things &mdash;
                    gentle reminders, real talk and smart ways to support learning at home.</p>
                </div>
            </article>
        </div>
    </div>
</section>
@endif

<div class="section_padding {{ $bnHasGuides ? 'pt-0' : '' }}">
    <div class="container">

        <div class="bn-pc-tabs">
            <a href="{{ route('frontend.parents-corner') }}" class="bn-pc-tab {{ $data['activeCategory'] === 'all' ? 'is-active' : '' }}">All</a>
            @foreach ($data['categories'] as $cat)
                <a href="{{ route('frontend.parents-corner', ['category' => $cat['slug']]) }}" class="bn-pc-tab {{ $data['activeCategory'] === $cat['slug'] ? 'is-active' : '' }}">{{ $cat['label'] }}</a>
            @endforeach
        </div>

        @foreach ($data['sections'] as $section)
            <div class="bn-pc-section">
                <h3 class="bn-pc-section-title">{{ $section['label'] }}</h3>

                @if ($section['videos']->isNotEmpty())
                    @include('frontend.partials.watch-learn-carousel', ['videos' => $section['videos'], 'orientation' => 'landscape'])
                @endif

                @if ($section['topics']->isNotEmpty())
                    <div class="row">
                        @foreach ($section['topics'] as $topic)
                            <div class="col-md-6 col-lg-4 mb_30">
                                <a href="{{ route('frontend.knowledge-hub-page', $section['page']->slug) }}" class="bn-pc-card">
                                    <h4>{{ $topic->title }}</h4>
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($topic->explanation), 110) }}</p>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($section['videos']->isEmpty() && $section['topics']->isEmpty())
                    <p class="text-center text-secondary">Nothing here yet &mdash; check back soon.</p>
                @endif
            </div>
        @endforeach

    </div>
</div>

@endsection

@push('css')
<style>
    .bn-pc-tabs{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-bottom:48px;}
    .bn-pc-tab{padding:8px 18px;border-radius:20px;border:1px solid var(--bn-line,#d8ecf0);color:var(--bn-body,#334155);font-size:.88rem;font-weight:600;text-decoration:none;transition:all .15s ease;}
    .bn-pc-tab:hover{border-color:var(--bn-primary,#0097b2);color:var(--bn-primary,#0097b2);}
    .bn-pc-tab.is-active{background:var(--bn-primary,#0097b2);border-color:var(--bn-primary,#0097b2);color:#fff;}

    .bn-pc-section{margin-bottom:56px;}
    .bn-pc-section:last-child{margin-bottom:0;}
    .bn-pc-section-title{font-family:"Libre Baskerville",serif;color:var(--bn-ink,#0f2937);font-size:1.3rem;margin-bottom:22px;text-align:center;}

    .bn-pc-card{display:block;background:#f4fbfa;border:1px solid #d8ecf0;border-radius:14px;padding:24px;text-decoration:none;height:100%;transition:transform .15s ease,box-shadow .15s ease;}
    .bn-pc-card:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(15,27,61,.1);}
    .bn-pc-card h4{color:#0f1b3d;margin-bottom:6px;}
    .bn-pc-card p{color:#64748b;margin:0;font-size:.86rem;}
</style>
@endpush
