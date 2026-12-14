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

        @if (hasPermission('trial_slot_update'))
            <div class="card ot-card mb-3">
                <div class="card-body">
                    <form action="{{ route('trial-slot.page-mode') }}" method="post" class="row align-items-end g-2">
                        @csrf
                        <div class="col-auto">
                            <label class="form-label mb-1">Public "Demo Class" page shows</label>
                            <select name="free_trial_page_mode" class="form-control" style="min-width:280px">
                                <option value="trial" {{ Setting('free_trial_page_mode') != 'demo' && Setting('free_trial_page_mode') != 'off' ? 'selected' : '' }}>Trial Class (date/time slots below)</option>
                                <option value="demo" {{ Setting('free_trial_page_mode') == 'demo' ? 'selected' : '' }}>Demo Class (simple sign-up form)</option>
                                <option value="off" {{ Setting('free_trial_page_mode') == 'off' ? 'selected' : '' }}>Off (page and site links are hidden)</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button class="btn ot-btn-primary">{{ ___('common.update') }}</button>
                        </div>
                    </form>
                    <p class="text-secondary mb-0 mt-2" style="font-size:13px">This switches what visitors see at
                        <code>{{ url('/demo-class') }}</code>. The trial slots you manage below always stay
                        saved here regardless of which option is picked. "Off" hides the page itself (it shows a
                        simple "not open right now" notice) and removes the "Demo Class" / "Book a free trial"
                        links from the menu and site pages — switch back to Trial Class or Demo Class any time
                        to bring it all back.</p>
                </div>
            </div>

            <div class="card ot-card mb-3">
                <div class="card-body">
                    <h5 class="mb-3">Page text</h5>
                    <form action="{{ route('trial-slot.page-text') }}" method="post">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label mb-1">Page title</label>
                            <input type="text" name="free_trial_page_title" class="form-control" maxlength="150"
                                placeholder="Demo Class" value="{{ setting('free_trial_page_title') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label mb-1">Form heading</label>
                            <input type="text" name="free_trial_form_heading" class="form-control" maxlength="150"
                                placeholder="Try a demo class with us — free" value="{{ setting('free_trial_form_heading') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label mb-1">Form subtext</label>
                            <textarea name="free_trial_form_subtext" class="form-control" rows="2" maxlength="500"
                                placeholder="Tell us a little about your child and what you’re looking for. Our admissions team will set up a trial and get back to you.">{{ setting('free_trial_form_subtext') }}</textarea>
                        </div>
                        <p class="text-secondary mb-3" style="font-size:13px">Leave any field blank to use its default text shown above as a placeholder.</p>
                        <button class="btn ot-btn-primary">{{ ___('common.update') }}</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="table-content table-basic mt-20">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">{{ $data['title'] }}</h4>
                    @if (hasPermission('trial_slot_create'))
                        <a href="{{ route('trial-slot.create') }}" class="btn btn-lg ot-btn-primary">
                            <span><i class="fa-solid fa-plus"></i> </span><span>{{ ___('common.add') }}</span>
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    @if (hasPermission('trial_slot_delete') || hasPermission('trial_slot_update'))
                        @include('backend.partials.bulk-actions-bar')
                    @endif
                    <div class="table-responsive">
                        <table class="table table-bordered class-table">
                            <thead class="thead">
                                <tr>
                                    @if (hasPermission('trial_slot_delete') || hasPermission('trial_slot_update'))
                                        <th style="width:36px"><input type="checkbox" id="bulkSelectAll"></th>
                                    @endif
                                    <th class="serial">{{ ___('common.sr_no') }}</th>
                                    <th>{{ ___('common.Date') }}</th>
                                    <th>{{ ___('settings.time') }}</th>
                                    <th>{{ ___('settings.seats') }}</th>
                                    <th>{{ ___('settings.booked') }}</th>
                                    <th>{{ ___('common.status') }}</th>
                                    @if (hasPermission('trial_slot_update') || hasPermission('trial_slot_delete'))
                                        <th class="action">{{ ___('common.action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="tbody">
                                @forelse ($data['slots'] as $key => $row)
                                    <tr id="row_{{ $row->id }}">
                                        @if (hasPermission('trial_slot_delete') || hasPermission('trial_slot_update'))
                                            <td><input type="checkbox" class="bulk-row-checkbox" value="{{ $row->id }}"></td>
                                        @endif
                                        <td class="serial">{{ ++$key }}</td>
                                        <td>{{ $row->slot_date?->format('D, d M Y') }}</td>
                                        <td>{{ $row->time_label }}</td>
                                        <td>{{ $row->capacity }}</td>
                                        <td>{{ $row->booked_count }} <small class="text-secondary">({{ $row->remaining }} left)</small></td>
                                        <td>
                                            @if ($row->status == App\Enums\Status::ACTIVE)
                                                <span class="badge-basic-success-text">{{ ___('common.active') }}</span>
                                            @else
                                                <span class="badge-basic-danger-text">{{ ___('common.inactive') }}</span>
                                            @endif
                                        </td>
                                        @if (hasPermission('trial_slot_update') || hasPermission('trial_slot_delete'))
                                            <td class="action">
                                                <div class="dropdown dropdown-action">
                                                    <button type="button" class="btn-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <i class="fa-solid fa-ellipsis"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        @if (hasPermission('trial_slot_update'))
                                                            <li><a class="dropdown-item" href="{{ route('trial-slot.edit', $row->id) }}"><span class="icon mr-8"><i class="fa-solid fa-pen-to-square"></i></span>{{ ___('common.edit') }}</a></li>
                                                        @endif
                                                        @if (hasPermission('trial_slot_delete'))
                                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="delete_row('trial-slot/delete', {{ $row->id }})"><span class="icon mr-8"><i class="fa-solid fa-trash-can"></i></span><span>{{ ___('common.delete') }}</span></a></li>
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
                                            <p class="mb-0 text-center text-secondary font-size-90">{{ ___('settings.add_slots_note') }}</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="ot-pagination pagination-content d-flex justify-content-end align-content-center py-3">
                        <nav><ul class="pagination justify-content-between">{!! $data['slots']->links() !!}</ul></nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    @include('backend.partials.delete-ajax')
@endpush
@include('backend.partials.bulk-actions-ajax', ['bulkRoute' => 'trial-slot'])
