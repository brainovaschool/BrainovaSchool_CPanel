@extends('backend.master')

@section('title')
    {{ @$data['title'] }}
@endsection

@push('css')
    <style>
        .permission-matrix-table th,
        .permission-matrix-table td {
            vertical-align: middle;
        }
        .permission-matrix-table thead th {
            position: sticky;
            top: 0;
            background-color: var(--ot-bg-primary, #fff);
            z-index: 2;
            white-space: nowrap;
        }
        .permission-matrix-table td:first-child,
        .permission-matrix-table th:first-child {
            position: sticky;
            left: 0;
            background-color: var(--ot-bg-primary, #fff);
            z-index: 1;
            min-width: 220px;
            text-align: left;
        }
        .permission-matrix-table thead th:first-child {
            z-index: 3;
        }
        .permission-matrix-role-col {
            min-width: 150px;
            text-align: center;
        }
        .permission-matrix-cell {
            text-align: center;
        }
        .permission-matrix-cell .permission-list-td {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 4px 12px;
        }
        .permission-category-header {
            cursor: pointer;
            padding: 10px 14px;
            border: 1px solid #eaeaea;
            border-radius: 5px;
            background-color: var(--ot-bg-primary, #fff);
            color: var(--ot-text-primary);
        }
        .permission-category-header .permission-category-caret {
            transition: transform .2s ease;
            font-size: 12px;
            opacity: .6;
        }
        .permission-category-header[aria-expanded="true"] .permission-category-caret {
            transform: rotate(180deg);
        }
        .permission-category .table-responsive {
            border: 1px solid #eaeaea;
            border-top: none;
            border-radius: 0 0 5px 5px;
            max-height: 420px;
            overflow-y: auto;
        }
        .matrix-save-bar {
            position: sticky;
            bottom: 0;
            background-color: var(--ot-bg-primary, #fff);
            padding: 14px 0;
            border-top: 1px solid #eaeaea;
            z-index: 4;
        }
    </style>
@endpush

@section('content')
    <div class="page-content">

        {{-- bradecrumb Area S t a r t --}}
        <div class="page-header">
            <div class="row">
                <div class="col-sm-6">
                    <h4 class="bradecrumb-title mb-1">{{ $data['title'] }}</h1>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">{{ ___('users_roles.roles') }}</a></li>
                        <li class="breadcrumb-item">{{ ___('users_roles.permission_matrix') }}</li>
                    </ol>
                </div>
            </div>
        </div>
        {{-- bradecrumb Area E n d --}}

        <div class="card ot-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <strong>{{ ___('users_roles.permission_matrix') }}</strong>
                        <p class="mb-0 text-secondary font-size-90">{{ ___('users_roles.permission_matrix_hint') }}</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="matrixExpandAll">{{ ___('users_roles.expand_all') }}</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="matrixCollapseAll">{{ ___('users_roles.collapse_all') }}</button>
                        @if (hasPermission('role_create'))
                            <a href="{{ route('roles.create') }}" class="btn btn-sm ot-btn-primary">
                                <i class="fa-solid fa-plus"></i> {{ ___('users_roles.add_role') }}
                            </a>
                        @endif
                    </div>
                </div>

                @if ($data['roles']->isEmpty())
                    <div class="text-center gray-color py-5">
                        <img src="{{ asset('images/no_data.svg') }}" alt="" class="mb-primary" width="100">
                        <p class="mb-0 text-center">{{ ___('common.no_data_available') }}</p>
                    </div>
                @else
                    <form action="{{ route('roles.matrix.update') }}" method="post" id="permissionMatrixForm">
                        @csrf
                        <input type="hidden" name="role_ids" value="{{ $data['roles']->pluck('id')->implode(',') }}">

                        <div id="permissionMatrix">
                            @foreach ($data['permissionGroups'] as $category => $permissions)
                                @php($groupId = 'matrix-group-' . $loop->index)
                                <div class="permission-category mb-2">
                                    <div class="permission-category-header d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#{{ $groupId }}" role="button" aria-expanded="false">
                                        <strong>{{ $category }}</strong>
                                        <i class="fa-solid fa-chevron-down permission-category-caret"></i>
                                    </div>
                                    <div class="collapse" id="{{ $groupId }}">
                                        <div class="table-responsive">
                                            <table class="ot-basic-table ot-table-bg permission-matrix-table mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>{{ ___('users_roles.permission') }}</th>
                                                        @foreach ($data['roles'] as $role)
                                                            <th class="permission-matrix-role-col">
                                                                <div class="form-check d-flex align-items-center justify-content-center gap-1 mb-0">
                                                                    <input type="checkbox"
                                                                        class="form-check-input matrix-role-toggle"
                                                                        data-group="{{ $groupId }}"
                                                                        data-role-toggle="{{ $role->id }}"
                                                                        id="{{ $groupId }}-role-{{ $role->id }}-toggle">
                                                                    <label class="form-check-label fw-bold mb-0" for="{{ $groupId }}-role-{{ $role->id }}-toggle">{{ $role->name }}</label>
                                                                </div>
                                                            </th>
                                                        @endforeach
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($permissions as $permission)
                                                        <tr>
                                                            <td>{{ ___('users_roles.' . $permission->attribute) }}</td>
                                                            @foreach ($data['roles'] as $role)
                                                                <td class="permission-matrix-cell">
                                                                    <div class="permission-list-td">
                                                                        @foreach ($permission->keywords as $key => $keyword)
                                                                            @if ($keyword != '')
                                                                                <div class="input-check-radio">
                                                                                    <div class="form-check d-flex align-items-center">
                                                                                        <input type="checkbox"
                                                                                            class="form-check-input mr-4 permission-item"
                                                                                            data-group="{{ $groupId }}"
                                                                                            data-role="{{ $role->id }}"
                                                                                            name="permissions[{{ $role->id }}][]"
                                                                                            value="{{ $keyword }}"
                                                                                            id="{{ $groupId }}-{{ $role->id }}-{{ $keyword }}"
                                                                                            {{ in_array($keyword, (array) $role->permissions) ? 'checked' : '' }}>
                                                                                        <label class="custom-control-label" for="{{ $groupId }}-{{ $role->id }}-{{ $keyword }}">{{ ___('users_roles.' . $key) }}</label>
                                                                                    </div>
                                                                                </div>
                                                                            @endif
                                                                        @endforeach
                                                                    </div>
                                                                </td>
                                                            @endforeach
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="matrix-save-bar text-end">
                            <button type="submit" class="btn btn-lg ot-btn-primary"><i class="fa-solid fa-save"></i> {{ ___('common.save') }}</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        (function () {
            var container = document.getElementById('permissionMatrix');
            if (!container) {
                return;
            }

            function itemsFor(groupId, roleId) {
                return container.querySelectorAll('.permission-item[data-group="' + groupId + '"][data-role="' + roleId + '"]');
            }

            function refreshToggle(groupId, roleId) {
                var toggle = container.querySelector('.matrix-role-toggle[data-group="' + groupId + '"][data-role-toggle="' + roleId + '"]');
                if (!toggle) {
                    return;
                }
                var items = itemsFor(groupId, roleId);
                var checked = Array.prototype.filter.call(items, function (item) { return item.checked; }).length;
                toggle.checked = items.length > 0 && checked === items.length;
                toggle.indeterminate = checked > 0 && checked < items.length;
            }

            function refreshAllToggles() {
                container.querySelectorAll('.matrix-role-toggle').forEach(function (toggle) {
                    refreshToggle(toggle.getAttribute('data-group'), toggle.getAttribute('data-role-toggle'));
                });
            }

            container.addEventListener('change', function (event) {
                if (event.target.classList.contains('matrix-role-toggle')) {
                    var groupId = event.target.getAttribute('data-group');
                    var roleId = event.target.getAttribute('data-role-toggle');
                    itemsFor(groupId, roleId).forEach(function (item) { item.checked = event.target.checked; });
                    event.target.indeterminate = false;
                    return;
                }
                if (event.target.classList.contains('permission-item')) {
                    refreshToggle(event.target.getAttribute('data-group'), event.target.getAttribute('data-role'));
                }
            });

            refreshAllToggles();

            var expandAll = document.getElementById('matrixExpandAll');
            var collapseAll = document.getElementById('matrixCollapseAll');
            if (window.bootstrap && window.bootstrap.Collapse) {
                expandAll && expandAll.addEventListener('click', function () {
                    container.querySelectorAll('.collapse').forEach(function (el) {
                        bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).show();
                    });
                });
                collapseAll && collapseAll.addEventListener('click', function () {
                    container.querySelectorAll('.collapse').forEach(function (el) {
                        bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).hide();
                    });
                });
            }
        })();
    </script>
@endpush
