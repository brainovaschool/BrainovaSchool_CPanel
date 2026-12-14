@extends('frontend.master')
@section('title')
    {{ setting('free_trial_page_title') ?: 'Demo Class' }}
@endsection

@section('main')

    <div class="breadcrumb_area" data-background="{{ @globalAsset(@$sections['study_at']->upload->path, '1920X700.webp') }}">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    <div class="breadcam_wrap text-center">
                        <h3>{{ setting('free_trial_page_title') ?: 'Demo Class' }}</h3>
                        <div class="custom_breadcam">
                            <a href="{{ url('/') }}" class="breadcrumb-item">{{ ___('frontend.home') }}</a>
                            <a href="#" class="breadcrumb-item">{{ setting('free_trial_page_title') ?: 'Demo Class' }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="search_result_area section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-7">
                    <div class="search_result_box mb_30 text-center">
                        <div class="section__title mb_40 text-center">
                            <h3 class="mb-2">We're not booking this right now</h3>
                            <p class="mb-0">This page isn't open at the moment. Talk to our admissions team instead — they can tell you what's available for your child right now.</p>
                        </div>
                        <a href="{{ route('frontend.contact') }}" class="theme_btn small_btn3 min_windth_200 text-center">Talk to admissions</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
