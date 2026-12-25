{{--
    One Unit's card (title/fields, its Modules, each Module's lessons) -
    shared between the flat Units list (a 'short_course' program, or any
    unit on an 'academic_curriculum' program with no Term yet) and each
    Term's own Units list. Expects $unit and $unitNumber (the caller's own
    @foreach $loop->iteration, since that's not available once @include'd).
--}}
<div id="row_unit_{{ $unit->id }}" class="card ot-card mb-3">
    <div class="card-body">
        <details open>
            <summary style="cursor:pointer;" class="d-flex align-items-center justify-content-between">
                <strong>Unit {{ $unitNumber }} — {{ $unit->title }}</strong>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;"
                    onclick="event.preventDefault(); event.stopPropagation(); if (confirm('Delete this unit? Its modules go too — any lessons in them just fall back to the flat list, nothing about the lessons themselves is touched.')) delete_row('program-class-units/unit', {{ $unit->id }}, true);">
                    Delete
                </button>
            </summary>

            <div class="mt-3">
                <form action="{{ route('program-unit.update', $unit->id) }}" method="post">
                    @csrf
                    @method('PUT')
                    @include('program-class.units._unit-fields', ['unit' => $unit])
                    <div class="d-flex gap-2 mt-2">
                        <button type="submit" class="btn ot-btn-primary">Save Unit</button>
                    </div>
                </form>
                <form action="{{ route('program-unit.destroy', $unit->id) }}" method="post" class="mt-2" onsubmit="return confirm('Delete this unit? Its modules go too — any lessons in them just fall back to the flat list, nothing about the lessons themselves is touched.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete Unit</button>
                </form>

                <hr>
                <p class="fw-bold mb-2" style="font-size: 14px;">This unit's own resources (e.g. "Unit 1 test", "Final assessment")</p>
                @include('program-class.units._owner-resources', ['owner' => $unit, 'addRoute' => 'program-unit-material.quick-add'])

                <hr>
                <p class="fw-bold mb-2" style="font-size: 14px;">Modules in this unit</p>

                @forelse ($unit->modules as $module)
                    <details class="mb-2">
                        <summary style="cursor:pointer;" class="d-flex align-items-center justify-content-between">
                            <span>Module {{ $unitNumber }}.{{ $loop->iteration }} — {{ $module->title }}</span>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;"
                                onclick="event.preventDefault(); event.stopPropagation(); if (confirm('Delete this module? Its lessons just fall back to the flat list — nothing about them is touched.')) delete_row('program-class-modules', {{ $module->id }}, true);">
                                Delete
                            </button>
                        </summary>
                        <div class="mt-2 ps-3">
                            <form action="{{ route('program-module.update', $module->id) }}" method="post">
                                @csrf
                                @method('PUT')
                                @include('program-class.units._module-fields', ['module' => $module])
                                <button type="submit" class="btn btn-sm ot-btn-primary mt-2">Save Module</button>
                            </form>
                            <form action="{{ route('program-module.destroy', $module->id) }}" method="post" class="mt-2" onsubmit="return confirm('Delete this module? Its lessons just fall back to the flat list — nothing about them is touched.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete Module</button>
                            </form>

                            <hr>
                            <p class="fw-bold mb-2" style="font-size: 13px;">This module's own resources (e.g. "Module 1.4 test")</p>
                            @include('program-class.units._owner-resources', ['owner' => $module, 'addRoute' => 'program-module-material.quick-add'])

                            <hr>
                            <p class="fw-bold mb-2" style="font-size: 13px;">Lessons in this module ({{ $module->lessons->count() }})</p>
                            @if ($module->lessons->isNotEmpty())
                                {{-- Same bulk visibility as a single lesson's own Resources
                                     panel, just applied across every lesson in this module
                                     at once - see ProgramClassMaterialController::
                                     bulkSetVisibility(). --}}
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-2" style="font-size: 11px;">
                                    <span class="text-secondary">Bulk for this whole module:</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="students" data-value="1">Show all to students</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="students" data-value="0">Hide all from students</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="staff" data-value="1">Show all to staff</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="staff" data-value="0">Hide all from staff</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="download" data-value="1">Allow downloads (students)</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="download" data-value="0">Block downloads (students)</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="download_staff" data-value="1">Allow downloads (staff)</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 bulk-visibility-btn" style="font-size: 10px;" data-scope="module" data-id="{{ $module->id }}" data-field="download_staff" data-value="0">Block downloads (staff)</button>
                                </div>
                            @endif
                            @forelse ($module->lessons as $moduleLesson)
                                <details id="row_{{ $moduleLesson->id }}" style="font-size: 13px; border-bottom: 1px solid #eef0f3;">
                                    <summary class="d-flex align-items-center justify-content-between" style="padding: 4px 0; cursor: pointer; list-style: none;">
                                        <span class="d-flex align-items-center gap-2">
                                            <input type="checkbox" class="lesson-select-checkbox" value="{{ $moduleLesson->id }}" onclick="event.stopPropagation();">
                                            <span>{{ $moduleLesson->sort_order }}. {{ $moduleLesson->title }}</span>
                                        </span>
                                        <span class="d-flex align-items-center gap-2" onclick="event.stopPropagation();">
                                            <input type="number" min="0" class="form-control form-control-sm lesson-order-input" value="{{ $moduleLesson->sort_order }}" style="width:55px;" title="Display order" data-order-url="{{ route('program-unit.update-lesson-order', $moduleLesson->id) }}">
                                            @include('program-class.units._lesson-review-controls', ['lesson' => $moduleLesson])
                                            <a href="{{ route('program-class.edit', $moduleLesson->id) }}" class="text-decoration-none">Edit</a>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;" onclick="delete_row('program-class/delete', {{ $moduleLesson->id }}, true)">Delete</button>
                                        </span>
                                    </summary>
                                    @include('program-class.units._lesson-resources', ['lesson' => $moduleLesson])
                                </details>
                            @empty
                                <p class="text-secondary" style="font-size: 13px;">No lessons assigned to this module yet — the CSV you imported either had no matching "lesson" column filled in for this module's rows, or none yet exist with those titles.</p>
                            @endforelse
                        </div>
                    </details>
                @empty
                    <p class="text-secondary" style="font-size: 13px;">No modules yet.</p>
                @endforelse

                <details class="mt-2">
                    <summary style="cursor:pointer; font-size: 13px;"><i class="fa-solid fa-plus"></i> Add a module to this unit</summary>
                    <form action="{{ route('program-module.store', $unit->id) }}" method="post" class="mt-2 ps-3">
                        @csrf
                        @include('program-class.units._module-fields', ['module' => null])
                        <button type="submit" class="btn btn-sm ot-btn-primary mt-2">Add Module</button>
                    </form>
                </details>
            </div>
        </details>
    </div>
</div>
