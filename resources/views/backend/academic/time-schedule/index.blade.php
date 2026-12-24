@extends('backend.master')
@section('title')
    {{ @$data['title'] }}
@endsection
@section('content')
    <div class="page-content">

        {{-- bradecrumb Area S t a r t --}}
        <div class="page-header">
            <div class="row">
                <div class="col-sm-6">
                    <h4 class="bradecrumb-title mb-1">{{ $data['title'] }}</h1>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item">{{ $data['title'] }}</li>
                    </ol>
                </div>
            </div>
        </div>
        {{-- bradecrumb Area E n d --}}

        <!--  table content start -->
        <div class="table-content table-basic mt-20">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">{{ $data['title'] }}</h4>
                    @if (hasPermission('time_schedule_create'))
                        <a href="{{ route('time_schedule.create') }}" class="btn btn-lg ot-btn-primary">
                            <span><i class="fa-solid fa-plus"></i> </span>
                            <span class="">{{ ___('common.add') }}</span>
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    @if (hasPermission('time_schedule_delete'))
                        @include('backend.partials.bulk-actions-bar', ['bulkStatusToggle' => false])
                    @endif
                    <div class="table-responsive">
                        <table class="table table-bordered class-table">
                            <thead class="thead">
                                <tr>
                                    @if (hasPermission('time_schedule_delete'))
                                        <th><input type="checkbox" id="bulkSelectAll"></th>
                                    @endif
                                    <th class="serial">{{ ___('common.sr_no') }}</th>
                                    <th class="purchase">{{ ___('academic.type') }}</th>
                                    <th class="purchase">{{ ___('academic.start_time') }}</th>
                                    <th class="purchase">{{ ___('academic.end_time') }}</th>
                                    <th class="purchase">Used in</th>
                                    <th class="purchase">{{ ___('common.status') }}</th>
                                    @if (hasPermission('time_schedule_update') || hasPermission('time_schedule_delete'))
                                        <th class="action">{{ ___('common.action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="tbody">
                                @forelse ($data['time_schedule'] as $key => $row)
                                <tr id="row_{{ $row->id }}">
                                    @if (hasPermission('time_schedule_delete'))
                                        <td><input type="checkbox" class="bulk-row-checkbox" value="{{ $row->id }}"></td>
                                    @endif
                                    <td class="serial">{{ ++$key }}</td>
                                    <td>
                                        @if ($row->type == 1)
                                            <span class="badge-basic-success-text">{{ ___('academic.class') }}</span>
                                        @else
                                            <span class="badge-basic-primary-text">{{ ___('academic.exam') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ formatTimeAMPM($row->start_time) }}</td>
                                    <td>{{ formatTimeAMPM($row->end_time) }}</td>
                                    <td>
                                        @php $usedIn = $row->usedIn(); @endphp
                                        @forelse ($usedIn as $use)
                                            <span class="d-block" style="font-size:.85rem;">
                                                {{ $use['class'] }}@if($use['section']) - {{ $use['section'] }}@endif
                                                @if($use['subject']) <span class="text-secondary">({{ $use['subject'] }})</span>@endif
                                            </span>
                                        @empty
                                            <span class="text-secondary" style="font-size:.85rem;">Not yet scheduled</span>
                                        @endforelse
                                    </td>
                                    <td>
                                        @if ($row->status == App\Enums\Status::ACTIVE)
                                            <span class="badge-basic-success-text">{{ ___('common.active') }}</span>
                                        @else
                                            <span class="badge-basic-danger-text">{{ ___('common.inactive') }}</span>
                                        @endif
                                    </td>
                                    @if (hasPermission('time_schedule_update') || hasPermission('time_schedule_delete'))
                                        <td class="action">
                                            <div class="dropdown dropdown-action">
                                                <button type="button" class="btn-dropdown" data-bs-toggle="dropdown"
                                                    aria-expanded="false">
                                                    <i class="fa-solid fa-ellipsis"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end ">
                                                    @if (hasPermission('time_schedule_update'))
                                                        <li>
                                                            <a class="dropdown-item"
                                                                href="{{ route('time_schedule.edit', $row->id) }}"><span
                                                                    class="icon mr-8"><i
                                                                        class="fa-solid fa-pen-to-square"></i></span>
                                                                {{ ___('common.edit') }}</a>
                                                        </li>
                                                    @endif
                                                    @if (hasPermission('time_schedule_delete'))
                                                        <li>
                                                            <a class="dropdown-item" href="javascript:void(0);"
                                                                onclick="delete_row('time_schedule/delete', {{ $row->id }})">
                                                                <span class="icon mr-8"><i
                                                                        class="fa-solid fa-trash-can"></i></span>
                                                                <span>{{ ___('common.delete') }}</span>
                                                            </a>
                                                        </li>
                                                    @endif
                                                </ul>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="100%" class="text-center gray-color">
                                        <img src="{{ asset('images/no_data.svg') }}" alt="" class="mb-primary" width="100">
                                        <p class="mb-0 text-center">{{ ___('common.no_data_available') }}</p>
                                        <p class="mb-0 text-center text-secondary font-size-90">
                                            {{ ___('common.please_add_new_entity_regarding_this_table') }}</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <!--  table end -->
                    <!--  pagination start -->

                        <div class="ot-pagination pagination-content d-flex justify-content-end align-content-center py-3">
                            <nav aria-label="Page navigation example">
                                <ul class="pagination justify-content-between">
                                    {!!$data['time_schedule']->links() !!}
                                </ul>
                            </nav>
                        </div>

                    <!--  pagination end -->
                </div>
            </div>
        </div>
        <!--  table content end -->

    </div>
@endsection

@push('script')
    @include('backend.partials.delete-ajax')
@endpush
@include('backend.partials.bulk-actions-ajax', ['bulkRoute' => 'time/schedule'])
