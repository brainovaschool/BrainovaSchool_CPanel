@extends('frontend.master')
@section('title_full')
    Free Online Assessment for Grades 1 to 8 | Brainova School
@endsection
@section('meta_description')
    Register your child for Brainova School's free online assessment, Grades 1 to 8. We email the link straight away and your child takes it when ready.
@endsection

@section('main')

    <div class="breadcrumb_area" data-background="{{ @globalAsset(@$sections['study_at']->upload->path, '1920X700.webp') }}">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    <div class="breadcam_wrap text-center">
                        <h1>Register for an Assessment</h1>
                        <div class="custom_breadcam">
                            <a href="{{ url('/') }}" class="breadcrumb-item">{{ ___('frontend.home') }}</a>
                            <a href="#" class="breadcrumb-item">Register for an Assessment</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="search_result_area section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-9">
                    <div class="search_result_box mb_30">
                        @if (session('message'))
                            <div class="section__title mb_40 text-center">
                                <h5 class="mb-0 text-success">{{ session('message') }}</h5>
                                <a href="{{ route('frontend.register-assessment') }}" class="theme_btn small_btn3 min_windth_200 text-center mt_30 d-inline-block">Register another child</a>
                            </div>
                        @else
                            <div class="section__title mb_40 text-center">
                                <h3 class="mb-2">Register your child for an assessment</h3>
                                <p class="mb-0">Fill in a few details and we'll email the assessment link straight away — your child can take it whenever you're ready.</p>
                                <p class="mb-0 mt_10"><small>Free for Grades 1 to 8. Grades 9 and above (Matric, Intermediate, O/A Levels, Edexcel) coming soon.</small></p>
                            </div>
                        @endif

                        <style>
                            /* Scoped to this form only - .ot-input/select/textarea are shared
                               theme classes used on other pages, so this never touches them. */
                            .bn-assess-form .ot-input, .bn-assess-form select, .bn-assess-form textarea { border: 1px solid #c7d0db !important; }
                            .bn-assess-form .ot-input:focus, .bn-assess-form select:focus, .bn-assess-form textarea:focus { border-color: #0097b2 !important; }
                        </style>
                        <form class="form-area bn-assess-form" action="{{ route('frontend.register-assessment.store') }}" method="post">
                            @csrf
                            <div class="row">
                                <div class="col-xl-6">
                                    <label class="primary_label2">Parent / guardian name <span class="text-danger">*</span></label>
                                    <input name="guardian_name" value="{{ old('guardian_name') }}" required type="text"
                                        class="form-control ot-input mb_30 @error('guardian_name') is-invalid @enderror"
                                        placeholder="Your name">
                                    @error('guardian_name')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                </div>
                                <div class="col-xl-6">
                                    <label class="primary_label2">Child's name <span class="text-danger">*</span></label>
                                    <input name="student_name" value="{{ old('student_name') }}" required type="text"
                                        class="form-control ot-input mb_30 @error('student_name') is-invalid @enderror"
                                        placeholder="Child's full name">
                                    @error('student_name')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                </div>
                                <div class="col-xl-4">
                                    <label class="primary_label2">Child's age</label>
                                    <input name="student_age" value="{{ old('student_age') }}" type="text"
                                        class="form-control ot-input mb_30" placeholder="e.g. 8 years">
                                </div>
                                <div class="col-xl-4">
                                    <label class="primary_label2">Grade <span class="text-danger">*</span></label>
                                    <select name="grade" required class="form-control ot-input mb_30 @error('grade') is-invalid @enderror" {{ empty($data['eligibleGrades']) ? 'disabled' : '' }}>
                                        <option value="">— Select —</option>
                                        @foreach ($data['eligibleGrades'] ?? [] as $g)
                                            <option value="{{ $g }}" {{ (string) old('grade') === (string) $g ? 'selected' : '' }}>Grade {{ $g }}</option>
                                        @endforeach
                                        {{-- Not yet open for registration - shown so parents know what's
                                             coming, but disabled options are never submitted, so this
                                             never needs backend validation to match. --}}
                                        <optgroup label="Secondary level (coming soon)">
                                            <option disabled>Grade 9 (coming soon)</option>
                                            <option disabled>Grade 10 (coming soon)</option>
                                            <option disabled>Matric / SSC (coming soon)</option>
                                            <option disabled>O Levels / IGCSE (coming soon)</option>
                                            <option disabled>International GCSE (coming soon)</option>
                                        </optgroup>
                                        <optgroup label="Higher secondary level (coming soon)">
                                            <option disabled>Grade 11 (coming soon)</option>
                                            <option disabled>Grade 12 (coming soon)</option>
                                            <option disabled>Intermediate / HSSC (coming soon)</option>
                                            <option disabled>AS / A Levels (coming soon)</option>
                                            <option disabled>International A Levels (coming soon)</option>
                                        </optgroup>
                                    </select>
                                    @error('grade')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                    @if (empty($data['eligibleGrades']))
                                        <small class="text-danger d-block mb_20">No assessments are open for registration yet — please check back soon.</small>
                                    @endif
                                </div>
                                <div class="col-xl-4">
                                    <label class="primary_label2">Syllabus <span class="text-danger">*</span></label>
                                    <select name="syllabus" required class="form-control ot-input mb_30 @error('syllabus') is-invalid @enderror">
                                        <option value="">— Select —</option>
                                        <optgroup label="Pakistani">
                                            @foreach (['SNC', 'Matric (SSC)', 'Intermediate (HSSC)'] as $syl)
                                                <option value="{{ $syl }}" {{ old('syllabus') === $syl ? 'selected' : '' }}>{{ $syl }}</option>
                                            @endforeach
                                        </optgroup>
                                        @foreach (['Cambridge', 'Pearson Edexcel', 'Oxford', 'Other'] as $syl)
                                            <option value="{{ $syl }}" {{ old('syllabus') === $syl ? 'selected' : '' }}>{{ $syl }}</option>
                                        @endforeach
                                    </select>
                                    @error('syllabus')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                </div>
                                <div class="col-xl-12">
                                    <label class="primary_label2">Subject(s) <span class="text-danger">*</span></label>
                                    <div class="row mb_20" id="bnSubjectRow">
                                        @foreach ($data['subjects'] as $subj)
                                            <div class="col-6 col-md-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="subjects[]" id="subj_{{ $loop->index }}" value="{{ $subj }}" {{ in_array($subj, (array) old('subjects', [])) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="subj_{{ $loop->index }}">{{ $subj }}</label>
                                                    <small class="bn-subj-unavail text-muted d-block" style="display:none !important">Not available for this grade</small>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    @error('subjects')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                    @error('subjects.*')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                </div>
                                <div class="col-xl-6">
                                    <label class="primary_label2">Email <span class="text-danger">*</span></label>
                                    <input name="email" value="{{ old('email') }}" required type="email"
                                        class="form-control ot-input mb_30 @error('email') is-invalid @enderror"
                                        placeholder="you@example.com">
                                    @error('email')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                </div>
                                <div class="col-xl-6">
                                    <label class="primary_label2">WhatsApp number <span class="text-danger">*</span></label>
                                    <input name="whatsapp_number" value="{{ old('whatsapp_number') }}" required type="text"
                                        class="form-control ot-input mb_30 @error('whatsapp_number') is-invalid @enderror"
                                        placeholder="e.g. +92 3xx xxxxxxx">
                                    @error('whatsapp_number')<small class="text-danger d-block mb_20">{{ $message }}</small>@enderror
                                </div>
                                <div class="col-xl-6">
                                    <label class="primary_label2">City</label>
                                    <input name="city" value="{{ old('city') }}" type="text" class="form-control ot-input mb_30">
                                </div>

                                <div class="col-xl-12">
                                    <label class="primary_label2">Anything else?</label>
                                    <textarea name="message" rows="4" class="form-control ot-textarea mb_30"
                                        placeholder="Anything you'd like us to know">{{ old('message') }}</textarea>
                                </div>
                                {{-- H10: honeypot — invisible to people, bots fill it in and get silently rejected server-side --}}
                                <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">

                                <div class="col-xl-12 mb_20">
                                    <div class="form-check">
                                        <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" name="consent" id="registerConsent" value="1" {{ old('consent') ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="registerConsent">
                                            I agree Brainova may contact me about this request, and I've read the <a href="{{ route('frontend.page', 'privacy-policy') }}" target="_blank">Privacy Policy</a>.
                                        </label>
                                        @error('consent')<small class="text-danger d-block">{{ $message }}</small>@enderror
                                    </div>
                                </div>

                                <div class="col-xl-12">
                                    <button type="submit" id="bnRegisterSubmit" class="theme_btn small_btn3 min_windth_200 text-center">Send me the assessment link</button>
                                    <p id="bnRegisterWait" class="mt_10" style="display:none;color:#0097b2;">Submitting your request — please wait a moment…</p>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@push('script')
<script>
(function () {
    var form = document.getElementById('bnRegisterSubmit') && document.getElementById('bnRegisterSubmit').closest('form');
    if (!form) return;
    form.addEventListener('submit', function () {
        var btn = document.getElementById('bnRegisterSubmit'), wait = document.getElementById('bnRegisterWait');
        if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
        if (wait) wait.style.display = 'block';
    });

    // Grade => subjects actually offered there (e.g. Science only from
    // Grade 4 up) - same data the server validates against, so a
    // disabled checkbox here is never the only thing stopping it.
    var subjectsByGrade = @json($data['subjectsByGrade'] ?? []);
    var gradeSelect = form.querySelector('select[name="grade"]'), subjectRow = document.getElementById('bnSubjectRow');
    if (!gradeSelect || !subjectRow) return;
    function applyGradeSubjects() {
        var allowed = subjectsByGrade[gradeSelect.value];
        subjectRow.querySelectorAll('.form-check').forEach(function (row) {
            var box = row.querySelector('input[type="checkbox"]'), note = row.querySelector('.bn-subj-unavail');
            var ok = !allowed || allowed.indexOf(box.value) !== -1;
            box.disabled = !ok;
            if (!ok) box.checked = false;
            if (note) note.style.setProperty('display', ok ? 'none' : 'block', 'important');
        });
    }
    gradeSelect.addEventListener('change', applyGradeSubjects);
    applyGradeSubjects();
})();
</script>
@endpush

@endsection
