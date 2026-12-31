@extends('backend.master')
@section('title')
    {{ @$data['title'] }}
@endsection
@section('content')
    <div class="page-content">

        <div class="page-header">
            <div class="row">
                <div class="col-sm-6">
                    <h4 class="bradecrumb-title mb-1">{{ $data['title'] }}</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item">{{ $data['title'] }}</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="table-content table-basic mt-20">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">{{ $data['title'] }}</h4>
                    <div>
                        @if (hasPermission('program_update'))
                            <a href="{{ route('program-import.package-form') }}" class="btn btn-lg btn-outline-secondary">
                                <span><i class="fa-solid fa-box-open"></i> </span><span>Import Course Package</span>
                            </a>
                            <a href="{{ route('program-import.create') }}" class="btn btn-lg btn-outline-secondary">
                                <span><i class="fa-solid fa-file-csv"></i> </span><span>Import Programs (CSV)</span>
                            </a>
                        @endif
                        @if (hasPermission('program_create'))
                            <a href="{{ route('program.create') }}" class="btn btn-lg ot-btn-primary">
                                <span><i class="fa-solid fa-plus"></i> </span><span>{{ ___('common.add') }}</span>
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <form method="get" class="d-flex align-items-end gap-2 flex-wrap mb-3 p-2 border rounded">
                        <div>
                            <label class="form-label small mb-1">{{ ___('settings.category') }}</label>
                            <select name="category" class="form-control form-control-sm" style="max-width:180px">
                                <option value="">{{ ___('common.all') }}</option>
                                @foreach ($data['categories'] as $item)
                                    <option value="{{ $item->id }}" {{ request('category') == $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small mb-1">{{ ___('settings.focus_area') }}</label>
                            <select name="focus_area" class="form-control form-control-sm" style="max-width:180px">
                                <option value="">{{ ___('common.all') }}</option>
                                @foreach ($data['focuses'] as $item)
                                    <option value="{{ $item->id }}" {{ request('focus_area') == $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small mb-1">{{ ___('settings.class') }}</label>
                            <select name="class" class="form-control form-control-sm" style="max-width:160px">
                                <option value="">{{ ___('common.all') }}</option>
                                @foreach ($data['classesList'] as $item)
                                    <option value="{{ $item->id }}" {{ request('class') == $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small mb-1">{{ ___('settings.section') }}</label>
                            <select name="section" class="form-control form-control-sm" style="max-width:160px">
                                <option value="">{{ ___('common.all') }}</option>
                                @foreach ($data['sections'] as $item)
                                    <option value="{{ $item->id }}" {{ request('section') == $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small mb-1">{{ ___('settings.subject') }}</label>
                            <select name="subject" class="form-control form-control-sm" style="max-width:160px">
                                <option value="">{{ ___('common.all') }}</option>
                                @foreach ($data['subjects'] as $item)
                                    <option value="{{ $item->id }}" {{ request('subject') == $item->id ? 'selected' : '' }}>{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            @if (collect(request()->only(['category', 'focus_area', 'class', 'section', 'subject']))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
                                <a href="{{ route('program.index') }}" class="btn btn-sm ot-btn-secondary"><i class="fa fa-times"></i> {{ ___('common.clear') }}</a>
                            @endif
                            <button type="submit" class="btn btn-sm ot-btn-info"><i class="fa fa-filter"></i> {{ ___('common.filter') }}</button>
                        </div>
                    </form>
                    @if (hasPermission('program_delete') || hasPermission('program_update'))
                        @include('backend.partials.bulk-actions-bar')
                    @endif
                    @if (hasPermission('program_update'))
                        @include('website-setup.program._bulk-resource-visibility-bar')
                    @endif
                    <div class="table-responsive">
                        <table class="table table-bordered class-table">
                            <thead class="thead">
                                <tr>
                                    @if (hasPermission('program_delete') || hasPermission('program_update'))
                                        <th style="width:36px"><input type="checkbox" id="bulkSelectAll"></th>
                                    @endif
                                    <th class="serial">{{ ___('common.sr_no') }}</th>
                                    <th>{{ ___('common.image') }}</th>
                                    <th>{{ ___('common.title') }}</th>
                                    <th>{{ ___('settings.category') }}</th>
                                    <th>{{ ___('settings.focus_area') }}</th>
                                    <th>{{ ___('common.price') }}</th>
                                    <th>{{ ___('common.Serial') }}</th>
                                    <th>{{ ___('common.status') }}</th>
                                    @if (hasPermission('program_update') || hasPermission('program_delete'))
                                        <th class="action">{{ ___('common.action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="tbody">
                                @forelse ($data['programs'] as $key => $row)
                                    <tr id="row_{{ $row->id }}">
                                        @if (hasPermission('program_delete') || hasPermission('program_update'))
                                            <td><input type="checkbox" class="bulk-row-checkbox" value="{{ $row->id }}"></td>
                                        @endif
                                        <td class="serial">{{ ++$key }}</td>
                                        <td>
                                            <div class="user-avatar">
                                                <img src="{{ $row->image ?: asset('images/no_data.svg') }}" alt="" style="width:44px;height:32px;object-fit:cover;border-radius:5px">
                                            </div>
                                        </td>
                                        <td>{{ $row->title }}</td>
                                        <td>{{ @$row->category->name }}</td>
                                        <td>{{ @$row->focus->name ?? '—' }}</td>
                                        <td>{{ $row->price ?: '—' }}</td>
                                        <td>{{ $row->sort_order }}</td>
                                        <td>
                                            @if ($row->status == App\Enums\Status::ACTIVE)
                                                <span class="badge-basic-success-text">{{ ___('common.active') }}</span>
                                            @else
                                                <span class="badge-basic-danger-text">{{ ___('common.inactive') }}</span>
                                            @endif
                                        </td>
                                        @if (hasPermission('program_update') || hasPermission('program_delete'))
                                            <td class="action">
                                                <div class="dropdown dropdown-action">
                                                    <button type="button" class="btn-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <i class="fa-solid fa-ellipsis"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        @if (hasPermission('program_update'))
                                                            <li>
                                                                <a class="dropdown-item" href="{{ route('program.edit', $row->id) }}">
                                                                    <span class="icon mr-8"><i class="fa-solid fa-pen-to-square"></i></span>{{ ___('common.edit') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if (hasPermission('program_delete'))
                                                            <li>
                                                                <a class="dropdown-item" href="javascript:void(0);"
                                                                    onclick="delete_row('program/delete', {{ $row->id }})">
                                                                    <span class="icon mr-8"><i class="fa-solid fa-trash-can"></i></span>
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
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="ot-pagination pagination-content d-flex justify-content-end align-content-center py-3">
                        <nav>
                            <ul class="pagination justify-content-between">
                                {!! $data['programs']->links() !!}
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    @include('backend.partials.delete-ajax')
@endpush
@include('backend.partials.bulk-actions-ajax', ['bulkRoute' => 'program'])
