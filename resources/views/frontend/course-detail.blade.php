@extends('frontend.master')

@php
    $course = $data['course'] ?? [];
    $pageTitle = $course['title'] ?? ___('frontend.Courses');
    $pillarName = is_object($course) ? ($course->focus->name ?? $course->category->name ?? ___('frontend.Courses')) : ___('frontend.Courses');
@endphp

@section('title_full')
    {{ $pageTitle }} | Online at Brainova School
@endsection
@section('meta_description')
    {{ \App\Support\Seo::courseDescription($data['course']) }}
@endsection

@push('css')
@php
    // Course details and breadcrumb trail for search engines.
    $seoUrl = route('frontend.course-detail', $course->slug);
    $seoCourse = ['@context' => 'https://schema.org', '@graph' => [
        [
            '@type'       => 'Course',
            'name'        => \App\Support\Seo::clean($course->title),
            'description' => \App\Support\Seo::courseDescription($course),
            'url'         => $seoUrl,
            'provider'    => ['@id' => url('/') . '#organization'],
        ],
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Courses', 'item' => route('frontend.courses')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => \App\Support\Seo::clean($course->title), 'item' => $seoUrl],
            ],
        ],
    ]];
@endphp
<script type="application/ld+json">{!! json_encode($seoCourse, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<link rel="stylesheet" href="{{ global_asset('frontend') }}/css/frontend-courses.css?v=20261231">
@endpush

@section('main')

<!-- bradcam::start (same pattern as events / news detail) -->
<div class="breadcrumb_area" data-background="{{ @globalAsset(@$sections['study_at']->upload->path, '1920X700.webp') }}">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-8">
                <div class="breadcam_wrap text-center">
                    <h3>{{ $pillarName }}</h3>
                    <div class="custom_breadcam">
                        <a href="{{ url('/') }}" class="breadcrumb-item">{{ ___('frontend.home') }}</a>
                        <a href="{{ route('frontend.courses') }}" class="breadcrumb-item">{{ ___('frontend.Courses') }}</a>
                        <span class="breadcrumb-item">{{ \Illuminate\Support\Str::limit($course['title'] ?? '', 48) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- bradcam::end -->

<div class="news_page_area section_padding fe-course-detail-page">
    <div class="container">
        <div class="row">
            <div class="col-xl-8">
                <div class="news_page_info mb_25">
                    @if(!empty($course['detail_image']))
                        <div class="news_page_info_banner fe-course-detail-banner">
                            <img src="{{ $course['detail_image'] }}" alt="{{ $course['title'] ?? '' }}" class="img-fluid">
                        </div>
                    @endif

                    <span class="event_tag">{{ $course['badge'] ?? 'Program' }}</span>
                    <h1 class="event_page_title" style="font-size:24px">{{ $course['title'] ?? '' }}</h1>

                    <div class="event_wrap_location_time mb_40">
                        <h4>Program details</h4>
                        <ul>
                            @if(!empty($course['age_range']))
                                <li><strong>Age:</strong> {{ $course['age_range'] }}</li>
                            @endif
                            @if(!empty($course['grade']))
                                <li><strong>Grade:</strong> {{ trim(preg_replace('/^\s*grades?\s*:?\s*/i', '', $course['grade'])) }}</li>
                            @endif
                            @if(!empty($course['lessons']))
                                <li><strong>Lessons:</strong> {{ $course['lessons'] }}</li>
                            @endif
                            @if(!empty($course['duration']))
                                <li><strong>Duration:</strong> {{ $course['duration'] }}</li>
                            @endif
                            @if(!empty($course['class_days']) || !empty($course['class_time']))
                                <li><strong>Schedule:</strong> {{ trim(($course['class_days'] ?? '') . (!empty($course['class_days']) && !empty($course['class_time']) ? ', ' : '') . ($course['class_time'] ?? '')) }}</li>
                            @endif
                            @if(!empty($course['enrolled']))
                                <li><strong>Enrollment:</strong> {{ trim(preg_replace('/\s*[|,]?\s*fee\s*:.*/i', '', $course['enrolled'])) }}</li>
                            @endif
                            @if(!empty($course['price']))
                                <li><strong>Fee:</strong> {{ $course['price'] }}</li>
                            @endif
                        </ul>
                    </div>

                    @if(!empty($course['description']))
                        <p class="description_1 mb_24">{{ $course['description'] }}</p>
                    @endif

                    <div class="d-flex flex-wrap gap_15 align-items-center mb_40">
                        <a href="{{ route('frontend.contact') }}" class="theme_btn small_btn3 min_windth_150 text-center">{{ ___('frontend.contact_us') }}</a>
                        <a href="{{ route('frontend.online-admission') }}" class="theme_btn2 small_btn3 min_windth_150 text-center">{{ ___('frontend.online_admission') }}</a>
                        <a href="{{ route('frontend.courses') }}" class="theme_btn2 small_btn3 min_windth_150 text-center">← {{ ___('frontend.Courses') }}</a>
                    </div>

                    @if(!empty($course['overview']) && is_array($course['overview']))
                        <span class="event_tag">{{ ___('frontend.Overview') }}</span>
                        @foreach ($course['overview'] as $para)
                            <p class="description_1 mb_24">{{ $para }}</p>
                        @endforeach
                    @endif

                    @php
                        $feUnits = $data['course']->units ?? collect();
                        $feLessons = $data['approvedLessons'] ?? collect();
                        $feGroupedIds = collect();
                        foreach ($feUnits as $feUnit) {
                            foreach ($feUnit->modules as $feModule) {
                                $feGroupedIds = $feGroupedIds->merge($feLessons->where('program_module_id', $feModule->id)->pluck('id'));
                            }
                        }
                        $feUnassignedLessons = $feLessons->whereNotIn('id', $feGroupedIds->all())->values();
                    @endphp

                    @if (!empty($course['course_objectives']) || !empty($course['course_learning_outcomes']) || $feUnits->isNotEmpty() || $feUnassignedLessons->isNotEmpty())
                        <span class="event_tag">Curriculum</span>

                        @include('class-content._unit-info-block', [
                            'info_description' => null,
                            'info_objectives'  => $course['course_objectives'] ?? null,
                            'info_outcomes'    => $course['course_learning_outcomes'] ?? null,
                            'info_keywords'    => null,
                        ])

                        @foreach ($feUnits as $feUnit)
                            <details class="fe-curriculum-unit"@if ($loop->first) open @endif>
                                <summary class="fe-curriculum-unit-summary">
                                    <span class="fe-curriculum-unit-label">Unit {{ $loop->iteration }}</span>
                                    <span>{{ $feUnit->title }}</span>
                                </summary>
                                <div class="fe-curriculum-unit-body">
                                    @include('class-content._unit-info-block', [
                                        'info_description' => $feUnit->description,
                                        'info_objectives'  => $feUnit->objectives,
                                        'info_outcomes'    => $feUnit->outcomes,
                                        'info_keywords'    => $feUnit->keywords,
                                    ])

                                    @foreach ($feUnit->modules as $feModule)
                                        @php $feModuleLessons = $feLessons->where('program_module_id', $feModule->id)->values(); @endphp
                                        @if ($feModuleLessons->isNotEmpty())
                                            <details class="fe-curriculum-module">
                                                <summary class="fe-curriculum-module-summary">{{ $feModule->title }}</summary>
                                                <ul class="fe-curriculum-lesson-list">
                                                    @foreach ($feModuleLessons as $feLesson)
                                                        <li>
                                                            <strong>{{ $feLesson->title }}</strong>
                                                            @if ($feLesson->description)
                                                                <span class="fe-curriculum-lesson-desc">{{ $feLesson->description }}</span>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    @endforeach

                                    @if ($feUnit->hasEndOfUnitProject())
                                        <div class="fe-curriculum-project">
                                            <strong>End-of-unit project: {{ $feUnit->end_of_unit_project_title }}</strong>
                                            @if ($feUnit->end_of_unit_project_description)
                                                <p class="mb-0 mt-1">{{ $feUnit->end_of_unit_project_description }}</p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @endforeach

                        @if ($feUnassignedLessons->isNotEmpty())
                            <ul class="fe-curriculum-lesson-list">
                                @foreach ($feUnassignedLessons as $feLesson)
                                    <li>
                                        <strong>{{ $feLesson->title }}</strong>
                                        @if ($feLesson->description)
                                            <span class="fe-curriculum-lesson-desc">{{ $feLesson->description }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <style>
                            .fe-curriculum-unit { background: #fff; border: 1px solid #e5e7eb; border-left: 4px solid var(--theme-color, #0097b2); border-radius: 10px; margin-bottom: 1rem; }
                            .fe-curriculum-unit-summary { cursor: pointer; padding: 0.85rem 1rem; font-weight: 700; display: flex; align-items: center; gap: 0.6rem; list-style: none; }
                            .fe-curriculum-unit-summary::-webkit-details-marker { display: none; }
                            .fe-curriculum-unit-summary::after { content: '\f107'; font-family: 'Font Awesome 6 Free'; font-weight: 900; margin-left: auto; color: #94a3b8; transition: transform 0.15s; }
                            details[open] > .fe-curriculum-unit-summary::after { transform: rotate(180deg); }
                            .fe-curriculum-unit-label { font-size: 0.7rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #0e7490; background: #ecfeff; border: 1px solid #a5f3fc; border-radius: 999px; padding: 0.15rem 0.6rem; }
                            .fe-curriculum-unit-body { padding: 0 1rem 1rem; }
                            .fe-curriculum-module { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; margin: 0.75rem 0; }
                            .fe-curriculum-module-summary { cursor: pointer; padding: 0.6rem 0.85rem; font-weight: 700; font-size: 0.93rem; }
                            .fe-curriculum-lesson-list { list-style: none; margin: 0; padding: 0 0.85rem 0.75rem; }
                            .fe-curriculum-lesson-list li { padding: 0.4rem 0; border-bottom: 1px solid #eef0f3; font-size: 0.92rem; }
                            .fe-curriculum-lesson-list li:last-child { border-bottom: none; }
                            .fe-curriculum-lesson-desc { display: block; color: #64748b; font-size: 0.85rem; margin-top: 0.1rem; }
                            .fe-curriculum-project { margin-top: 0.75rem; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 0.75rem 0.9rem; font-size: 0.92rem; }
                        </style>
                    @endif

                    @if(!empty($course['format']))
                        <div class="event_wrap_location_time mb_30">
                            <h4>Schedule &amp; format</h4>
                            <p class="description_1 mb-0">{{ $course['format'] }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-xl-4">
                <div class="news_page_right_sidebar mb_25">
                    @if ($course->showsVideo())
                        <div class="fe-course-sidebar-video mb_30 text-center">
                            <h4 class="font_24 f_w_400 mb_15">Watch the program</h4>
                            @include('class-content._video-embed', ['video' => $course])
                        </div>
                    @endif

                    <div class="fe-course-sidebar-card">
                        @if(!empty($course['price']))
                            <div class="fe-course-sidebar-price mb_30">
                                <h4 class="font_24 f_w_400 mb_15">Online learning program</h4>
                                <p class="fe-course-sidebar-price__val mb-0">{{ $course['price'] }}</p>
                                <p class="small text-muted mt-2 mb-0">Confirm fee and availability with admissions.</p>
                            </div>
                        @endif

                        @if(!empty($course['highlights']) && is_array($course['highlights']))
                            <h4 class="font_24 f_w_400 mb_15">Highlights</h4>
                            <div class="event_page_info_details mb_30">
                                <ul class="event_page_lists">
                                    @foreach (array_slice($course['highlights'], 0, 4) as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <a href="{{ route('frontend.contact') }}" class="theme_btn small_btn3 min_windth_150 text-center w-100 d-inline-flex justify-content-center">{{ ___('frontend.contact_us') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
