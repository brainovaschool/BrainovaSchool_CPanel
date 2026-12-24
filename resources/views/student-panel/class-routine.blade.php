@extends('student-panel.partials.master')

@section('title')
{{ ___('common.Class Routine') }}
@endsection

@section('content')
    <div class="page-content">
        <div class="row">
            <div class="col-lg-12">
                <div class="d-flex align-items-center gap-2 bg-light p-3 rounded mb-3 flex-wrap">
                    <button class="btn btn-lg ot-btn-primary" onclick="printDiv('printableArea')">
                        {{___('common.print_now')}}
                        <span><i class="fa-solid fa-print"></i></span>
                    </button>
                    <a class="btn btn-lg ot-btn-primary" href="{{ route('student-panel-class-routine.pdf-generate') }}">
                        {{___('common.pdf_download')}}
                        <span><i class="fa-brands fa-dochub"></i></span>
                    </a>
                </div>

                <div class="card ot-card" id="printableArea">
                    <div class="card-body">
                        @if ($className || $sectionName)
                            <h4 class="mb-1">{{ ___('settings.class') }} {{ $className }} {{ ___('settings.routine') }}</h4>
                            <p class="text-secondary mb-4">{{ ___('settings.section') }} {{ $sectionName }}</p>
                        @else
                            <h4 class="mb-4">{{ ___('common.Class Routine') }}</h4>
                        @endif

                        @php $rows = $courseRows->concat($subjectRows); @endphp

                        @if ($rows->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-bordered class-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Course / Subject</th>
                                            @foreach ($days as $dayNum => $dayName)
                                                <th>{{ ___($dayName) }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rows as $row)
                                            <tr>
                                                <th>{{ $row['label'] }}</th>
                                                @foreach ($days as $dayNum => $dayName)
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
            </div>
        </div>
    </div>
@endsection
