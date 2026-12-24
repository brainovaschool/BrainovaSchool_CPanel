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
                        <h4 class="mb-1">{{ ___('settings.class') }} {{ $className }} {{ ___('settings.routine') }}</h4>
                        <p class="text-secondary mb-4">{{ ___('settings.section') }} {{ $sectionName }}</p>

                        @if (!empty($enrolledPrograms) && count($enrolledPrograms))
                            <h5 class="mb-3">My Courses ({{ count($enrolledPrograms) }})</h5>
                            <div class="table-responsive mb-4">
                                <table class="table table-bordered class-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Course</th>
                                            <th>Classes / week</th>
                                            <th>Days</th>
                                            <th>Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($enrolledPrograms as $program)
                                            <tr>
                                                <td>{{ $program->title }}</td>
                                                <td>{{ $program->classes_per_week ?? '—' }}</td>
                                                <td>{{ $program->class_days ?: '—' }}</td>
                                                <td>{{ $program->class_time ?: '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <h5 class="mb-3">Regular Online Classes</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered class-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Day/Time</th>
                                        @foreach ($timeSchedules as $timeSchedule)
                                            <th>{{ \Carbon\Carbon::parse($timeSchedule->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($timeSchedule->end_time)->format('h:i A') }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (\Config::get('site.days') as $dayNum => $dayName)
                                        <tr>
                                            <th>{{ ___($dayName) }}</th>
                                            @foreach ($timeSchedules as $key => $timeSchedule)
                                                @php
                                                    $data = (new \App\Repositories\StudentPanel\ClassRoutineRepository)->getSubjectTeacherRoomNo($timeSchedule->id, $dayNum);
                                                @endphp
                                                <td>
                                                    @if ($data)
                                                        <strong>{{ $data['subject'] }}</strong><br>
                                                        <span class="text-secondary" style="font-size:.85rem;">{{ $data['teacher'] }}<br>Room No: {{ $data['roomNo'] }}</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
