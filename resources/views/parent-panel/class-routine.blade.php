@extends('parent-panel.partials.master')

@section('title')
{{ ___('common.Class Routine') }}
@endsection

@section('content')
<div class="page-content">
    <div class="col-12 p-0">
        <form action="{{ route('parent-panel-class-routine.search') }}" method="post" id="classRoutineChildForm" enctype="multipart/form-data">
            @csrf
            <div class="card ot-card mb-24 position-relative z_1">
                <div class="card-header d-flex align-items-center gap-4 flex-wrap">
                    <h3 class="mb-0">{{ ___('common.Filtering') }}</h3>

                    <div class="card_header_right d-flex align-items-center gap-3 flex-fill justify-content-end flex-wrap">
                        <div class="single_large_selectBox">
                            <select class="nice-select niceSelect bordered_style wide @error('student') is-invalid @enderror" name="student">
                                <option value="">{{ ___('student_info.select_student') }}</option>
                                @foreach ($data['students'] as $item)
                                    <option {{ old('student', Session::get('student_id')) == $item->id ? 'selected' : '' }} value="{{ $item->id }}">{{ $item->first_name }} {{ $item->last_name }}</option>
                                @endforeach
                            </select>
                            @error('student')
                                <div id="validationServer04Feedback" class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <button class="btn btn-lg ot-btn-primary" type="submit">
                            {{ ___('common.Search') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @if ($data['student'])
        <div class="d-flex align-items-center gap-2 mb-24 flex-wrap">
            <button class="btn btn-lg ot-btn-primary" onclick="printDiv('printableArea')">
                {{ ___('common.print_now') }}
                <span><i class="fa-solid fa-print"></i></span>
            </button>
            <a class="btn btn-lg ot-btn-primary" href="{{ route('parent-panel-class-routine.pdf-generate', ['student' => $data['student']->id]) }}">
                {{ ___('common.pdf_download') }}
                <span><i class="fa-brands fa-dochub"></i></span>
            </a>
        </div>

        <div class="card ot-card" id="printableArea">
            <div class="card-body">
                @if (!empty($data['className']) || !empty($data['sectionName']))
                    <h4 class="mb-1">{{ ___('settings.class') }} {{ $data['className'] }} {{ ___('settings.routine') }}</h4>
                    <p class="text-secondary mb-4">{{ ___('settings.section') }} {{ $data['sectionName'] }}</p>
                @else
                    <h4 class="mb-4">{{ ___('common.Class Routine') }}</h4>
                @endif

                @php($rows = isset($data['courseRows']) ? $data['courseRows']->concat($data['subjectRows']) : collect())

                @if ($rows->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-bordered class-table mb-0">
                            <thead>
                                <tr>
                                    <th>Course / Subject</th>
                                    @foreach ($data['days'] as $dayNum => $dayName)
                                        <th>{{ ___($dayName) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <th>{{ $row['label'] }}</th>
                                        @foreach ($data['days'] as $dayNum => $dayName)
                                            <td>{{ $row['schedule'][$dayNum] ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center gray-color py-4">
                        <img src="{{ asset('images/no_data.svg') }}" alt="" class="mb-primary" width="100">
                        <p class="mb-0 text-center">{{ ___('common.no_data_available') }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
