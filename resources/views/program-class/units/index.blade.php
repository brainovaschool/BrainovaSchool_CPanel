@extends('backend.master')
@section('title')
    {{ @$data['title'] }}
@endsection

{{-- Provides the delete_row() JS a lesson's "Delete" button calls - same
     confirm-then-ajax-delete helper used everywhere else in the admin
     dashboard (this page doesn't share Course Details' own @once include
     of it, since lesson deletion wasn't reachable from here before). --}}
@include('backend.partials.delete-ajax')

@push('script')
<script>
    // Same ".ot_fileUploader" Browse-button pattern as program-class/_form.blade.php -
    // the theme's own main.js hides every <input type="file"> on the page, so the
    // visible placeholder + Browse button are what actually trigger it.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.ot-browse-btn');
        if (!btn) return;
        var input = btn.closest('.ot_fileUploader')?.querySelector('input[type="file"]');
        if (input) input.click();
    });
    document.addEventListener('change', function (e) {
        if (!e.target.matches('.ot_fileUploader input[type="file"]')) return;
        var placeholder = e.target.closest('.ot_fileUploader')?.querySelector('input[type="text"]');
        if (placeholder && e.target.files && e.target.files[0]) {
            placeholder.value = e.target.files[0].name;
        }
    });

    // Resource/lesson "pick the number" reorder + visibility toggle -
    // both save instantly via fetch(). Reorder reloads the page afterwards
    // so the list reflects the new order; visibility just dims/undims the
    // row in place.
    document.addEventListener('change', function (e) {
        var csrf = document.querySelector('meta[name="csrf-token"]').content;

        if (e.target.classList.contains('sort-order-input') || e.target.classList.contains('lesson-order-input')) {
            fetch(e.target.getAttribute('data-order-url'), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'sort_order=' + encodeURIComponent(e.target.value),
            }).then(function () { location.reload(); });
            return;
        }

        if (e.target.classList.contains('visibility-toggle-checkbox')) {
            var row = e.target.closest('.cc-res-row');
            var label = e.target.closest('label');
            var field = e.target.getAttribute('data-field') || 'students';
            fetch(e.target.getAttribute('data-toggle-url'), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'field=' + encodeURIComponent(field),
            }).then(function (r) {
                if (!r.ok) { throw new Error('Request failed'); }
                return r.json();
            })
              .then(function (data) {
                  if (row) {
                      // Same 3-step dimming as the initial page render: fully
                      // shown, hidden from one audience, or hidden from both.
                      if (data.is_visible && data.visible_to_staff) {
                          row.style.opacity = '1';
                      } else if (data.is_visible || data.visible_to_staff) {
                          row.style.opacity = '.65';
                      } else {
                          row.style.opacity = '.35';
                      }
                  }
                  // This saves instantly on every click - there's no
                  // separate "Save" button - but a checkbox flipping alone
                  // is easy to miss, so say so plainly right next to it.
                  if (label) {
                      var note = document.createElement('span');
                      note.textContent = ' Saved';
                      note.style.color = '#16a34a';
                      note.style.fontWeight = '700';
                      label.appendChild(note);
                      setTimeout(function () { note.remove(); }, 1500);
                  }
              })
              .catch(function () {
                  alert("Couldn't save that change. Please try again.");
                  e.target.checked = !e.target.checked;
              });
        }
    });

    // "Gradable" checkbox + its max-marks number, right next to the
    // Students/Staff/Download checkboxes above - both save together via
    // fetch() (there's no separate Save button here either), since a max
    // marks value only means anything once the checkbox is ticked. See
    // ProgramClassMaterialController::setGradable().
    document.addEventListener('change', function (e) {
        if (!e.target.classList.contains('gradable-toggle-checkbox') && !e.target.classList.contains('gradable-max-marks-input')) return;

        var csrf = document.querySelector('meta[name="csrf-token"]').content;
        var row = e.target.closest('.cc-res-row');
        var checkbox = row ? row.querySelector('.gradable-toggle-checkbox') : null;
        var maxMarksInput = row ? row.querySelector('.gradable-max-marks-input') : null;
        var url = e.target.getAttribute('data-gradable-url');
        if (!checkbox || !url) return;

        if (maxMarksInput) {
            maxMarksInput.style.display = checkbox.checked ? 'inline-block' : 'none';
        }

        var body = new URLSearchParams();
        body.append('is_gradable', checkbox.checked ? '1' : '0');
        body.append('max_marks', maxMarksInput ? (maxMarksInput.value || '') : '');

        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
        }).then(function (r) {
            if (!r.ok) { throw new Error('Request failed'); }
            return r.json();
        }).then(function () {
            var label = checkbox.closest('label');
            if (label) {
                var note = document.createElement('span');
                note.textContent = ' Saved';
                note.style.color = '#16a34a';
                note.style.fontWeight = '700';
                label.appendChild(note);
                setTimeout(function () { note.remove(); }, 1500);
            }
        }).catch(function () {
            alert("Couldn't save that change. Please try again.");
        });
    });

    // Bulk "Show/Hide all to/from students/staff" buttons, one per lesson
    // and one per module - see ProgramClassMaterialController::
    // bulkSetVisibility(). Reloads afterwards so every affected checkbox
    // and row's dimming reflects the change.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.bulk-visibility-btn');
        if (!btn) return;

        var field = btn.getAttribute('data-field');
        var showing = btn.getAttribute('data-value') === '1';
        var confirmMsg = (field === 'download' || field === 'download_staff')
            ? ((showing ? 'Allow' : 'Block') + ' downloading every resource here for ' + (field === 'download_staff' ? 'staff' : 'students') + '?')
            : ((showing ? 'Show' : 'Hide') + ' all resources here ' + (showing ? 'to' : 'from') + ' ' + (field === 'staff' ? 'staff' : 'students') + '?');
        if (!confirm(confirmMsg)) return;

        var body = new URLSearchParams();
        body.append('scope', btn.getAttribute('data-scope'));
        body.append('id', btn.getAttribute('data-id'));
        body.append('field', btn.getAttribute('data-field'));
        body.append('value', btn.getAttribute('data-value'));

        fetch('{{ route('program-class-material.bulk-visibility') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: body,
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            alert(data.message || 'Done.');
            location.reload();
        })
        .catch(function () {
            alert("Couldn't update those resources. Please try again.");
        });
    });

    // "Delete selected" bar - collects every checked .lesson-select-checkbox
    // (across every Unit/Module/Term card and the "not in any Module" list)
    // and deletes them all in one request, for cleaning up duplicates from
    // an accidental double-upload without clicking Delete one at a time.
    (function () {
        var countEl = document.getElementById('bulkDeleteCount');
        var btn = document.getElementById('bulkDeleteBtn');
        var selectAll = document.getElementById('bulkSelectAll');

        function all() {
            return Array.prototype.slice.call(document.querySelectorAll('.lesson-select-checkbox'));
        }
        function checked() {
            return Array.prototype.slice.call(document.querySelectorAll('.lesson-select-checkbox:checked'));
        }

        function refresh() {
            var n = checked().length;
            countEl.textContent = n;
            btn.disabled = n === 0;
            selectAll.checked = n > 0 && n === all().length;
        }

        selectAll.addEventListener('change', function () {
            all().forEach(function (c) { c.checked = selectAll.checked; });
            refresh();
        });

        document.addEventListener('change', function (e) {
            if (e.target.classList && e.target.classList.contains('lesson-select-checkbox')) {
                refresh();
            }
        });

        btn.addEventListener('click', function () {
            var ids = checked().map(function (c) { return c.value; });
            if (!ids.length) return;
            if (!confirm('Delete ' + ids.length + ' selected lesson(s)? This cannot be undone.')) return;

            var body = new URLSearchParams();
            ids.forEach(function (id) { body.append('lesson_ids[]', id); });

            fetch('{{ route('program-unit.bulk-delete-lessons', $data['program']->id) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: body,
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                alert(data.message || 'Done.');
                location.reload();
            })
            .catch(function () {
                alert("Couldn't delete those lessons. Please try again.");
            });
        });
    })();
</script>
@endpush

@section('content')
<div class="page-content">

    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm-8">
                <h4 class="bradecrumb-title mb-1">Units &amp; Modules</h4>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ ___('common.home') }}</a></li>
                    <li class="breadcrumb-item active">{{ $data['program']->title }}</li>
                </ol>
            </div>
            <div class="col-sm-4 text-end">
                <a href="{{ route('program-class.create', $data['program']->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-plus"></i> Add a lesson
                </a>
                <a href="{{ route('program-class.bulk-create', $data['program']->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-file-zipper"></i> Bulk import
                </a>
                <a href="{{ route('program.edit', $data['program']->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Program
                </a>
            </div>
        </div>
    </div>

    @php $pu_unapproved = $data['program']->programClasses->where('review_status', '!=', \App\Models\WebsiteSetup\ProgramClass::APPROVED)->count(); @endphp
    @if ((int) (auth()->user()->role_id ?? 0) === 1 && $pu_unapproved > 0)
        {{-- A lesson only reaches students once it's Approved - this fixes
             up any already sitting in Draft/review (e.g. imported before
             admin-created lessons started auto-approving) in one click,
             instead of opening each one. --}}
        <div class="alert alert-info d-flex align-items-center justify-content-between gap-2 flex-wrap">
            <span>{{ $pu_unapproved }} lesson(s) in this course aren't Approved yet, so students can't see them on Course Details.</span>
            <form action="{{ route('program-unit.approve-all-lessons', $data['program']->id) }}" method="post" onsubmit="return confirm('Approve all {{ $pu_unapproved }} lesson(s) in this course? They\'ll immediately become visible to enrolled students.');">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">Approve all lessons now</button>
            </form>
        </div>
    @endif

    <div id="bulkDeleteBar" class="alert alert-warning d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;">
            <input type="checkbox" id="bulkSelectAll">
            <span>Select all lessons on this page</span>
        </label>
        <span><span id="bulkDeleteCount">0</span> selected
            <button type="button" id="bulkDeleteBtn" class="btn btn-sm btn-danger ms-2" disabled>Delete selected</button>
        </span>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Please fix the following before saving:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p class="text-secondary mb-4" style="font-size: 14px;">
        Group this course's lessons into Units and, inside each, Modules — this is entirely optional.
        A lesson not assigned to a Module keeps showing in a plain flat list on Course Details, exactly as it does today.
        Assign a lesson to a Module from that lesson's own Edit screen.
    </p>

    @php $flatUnits = $data['program']->units->whereNull('program_term_id'); @endphp

    @if ($data['program']->isAcademicCurriculum())

        <p class="text-secondary mb-4" style="font-size: 14px;">
            This is an <strong>Academic curriculum</strong> course - organised into its own 6 Terms below, each with its own curriculum zip upload.
        </p>

        @foreach ($data['program']->terms as $term)
            <div class="card ot-card mb-4">
                <div class="card-body">
                    <h5 class="mb-2"><i class="fa-solid fa-calendar-days me-1"></i> {{ $term->title }}</h5>
                    <form action="{{ route('program-unit.term.import', $term->id) }}" method="post" enctype="multipart/form-data" class="d-flex align-items-center gap-2 flex-wrap mb-3">
                        @csrf
                        <div class="ot_fileUploader left-side mb-1" style="max-width: 360px;">
                            <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                            <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-lg ot-btn-primary">Browse</span></button>
                            <input type="file" class="d-none" name="curriculum_file" accept=".zip" required>
                        </div>
                        <button type="submit" class="btn ot-btn-primary">Upload {{ $term->title }} zip</button>
                        <a href="{{ route('program-unit.sample-csv') }}" class="small">Column format</a>
                    </form>

                    @forelse ($term->units as $unit)
                        @include('program-class.units._unit-card', ['unit' => $unit, 'unitNumber' => $loop->iteration])
                    @empty
                        <p class="text-secondary" style="font-size: 13px;">No units in {{ $term->title }} yet — upload its zip above, or add one by hand below.</p>
                    @endforelse

                    <details class="mt-2">
                        <summary style="cursor:pointer; font-size: 13px;"><i class="fa-solid fa-plus"></i> Add a unit to {{ $term->title }} by hand</summary>
                        <form action="{{ route('program-unit.store', $data['program']->id) }}" method="post" class="mt-2 ps-3">
                            @csrf
                            <input type="hidden" name="program_term_id" value="{{ $term->id }}">
                            @include('program-class.units._unit-fields', ['unit' => null])
                            <button type="submit" class="btn btn-sm ot-btn-primary mt-2">Add Unit</button>
                        </form>
                    </details>
                </div>
            </div>
        @endforeach

        @if ($flatUnits->isNotEmpty())
            <div class="card ot-card mb-4">
                <div class="card-body">
                    <h5 class="mb-2 text-secondary">Units not yet in a Term</h5>
                    @foreach ($flatUnits as $unit)
                        @include('program-class.units._unit-card', ['unit' => $unit, 'unitNumber' => $loop->iteration])
                    @endforeach
                </div>
            </div>
        @endif

    @else

        <div class="card ot-card mb-4">
            <div class="card-body">
                <h5 class="mb-1"><i class="fa-solid fa-file-csv me-1"></i> Upload curriculum</h5>
                <p class="text-secondary mb-2" style="font-size:.85rem;">
                    A plain CSV here only creates/updates the Unit, Module and Lesson <strong>names</strong> (plus each lesson's own one-line objectives) - no Lesson Plan/Slides/Classwork/Homework/Quiz files.
                    To bring those in at the same time, upload a <strong>zip</strong> instead: a <code>curriculum.csv</code> (same columns as the plain CSV) at its top level, plus a <code>materials.csv</code>
                    (columns: lesson, label, file) and a <code>files/</code> folder with the actual documents - the exact same Resources mechanism "Bulk import" below uses, just matching a lesson by its title instead of a serial number, and also setting up Units/Modules at the same time.
                    Matches by exact title to update what's already here rather than duplicate it — re-uploading a refined version of the same file is safe.
                    <a href="{{ route('program-unit.sample-csv') }}">Download the column format</a>.
                </p>
                <form action="{{ route('program-unit.import', $data['program']->id) }}" method="post" enctype="multipart/form-data" class="d-flex align-items-center gap-2 flex-wrap">
                    @csrf
                    <div class="ot_fileUploader left-side mb-1" style="max-width: 360px;">
                        <input class="form-control ot-input" type="text" value="" placeholder="No file chosen" readonly>
                        <button class="primary-btn-small-input ot-browse-btn" type="button"><span class="btn btn-lg ot-btn-primary">Browse</span></button>
                        <input type="file" class="d-none" name="curriculum_file" accept=".csv,.txt,.zip" required>
                    </div>
                    <button type="submit" class="btn ot-btn-primary">Import</button>
                </form>
            </div>
        </div>

        <div class="card ot-card mb-4">
            <div class="card-body">
                <details>
                    <summary style="cursor:pointer; font-weight: 700;"><i class="fa-solid fa-plus"></i> Add a new unit</summary>
                    <form action="{{ route('program-unit.store', $data['program']->id) }}" method="post" class="mt-3">
                        @csrf
                        @include('program-class.units._unit-fields', ['unit' => null])
                        <button type="submit" class="btn ot-btn-primary mt-2">Add Unit</button>
                    </form>
                </details>
            </div>
        </div>

        @forelse ($flatUnits as $unit)
            @include('program-class.units._unit-card', ['unit' => $unit, 'unitNumber' => $loop->iteration])
        @empty
            <div class="card ot-card">
                <div class="card-body text-secondary">No units added yet for {{ $data['program']->title }}.</div>
            </div>
        @endforelse

    @endif

    @php $unassignedLessons = $data['program']->programClasses->whereNull('program_module_id'); @endphp
    @if ($unassignedLessons->isNotEmpty())
        <div class="card ot-card mb-4">
            <div class="card-body">
                <h5 class="mb-2 text-secondary">Lessons not in any Module</h5>
                <p class="text-secondary mb-2" style="font-size: 13px;">
                    These still show on Course Details in a plain flat list. Assign one to a Module from its own Edit screen, or above via "Add a unit"/"Add a module".
                </p>
                @foreach ($unassignedLessons as $lesson)
                    <details id="row_{{ $lesson->id }}" style="font-size: 13px; border-bottom: 1px solid #eef0f3;">
                        <summary class="d-flex align-items-center justify-content-between" style="padding: 6px 0; cursor: pointer; list-style: none;">
                            <span class="d-flex align-items-center gap-2">
                                <input type="checkbox" class="lesson-select-checkbox" value="{{ $lesson->id }}" onclick="event.stopPropagation();">
                                <span>{{ $lesson->sort_order }}. {{ $lesson->title }}</span>
                            </span>
                            <span class="d-flex align-items-center gap-2" onclick="event.stopPropagation();">
                                <input type="number" min="0" class="form-control form-control-sm lesson-order-input" value="{{ $lesson->sort_order }}" style="width:55px;" title="Display order" data-order-url="{{ route('program-unit.update-lesson-order', $lesson->id) }}">
                                @include('program-class.units._lesson-review-controls', ['lesson' => $lesson])
                                <a href="{{ route('program-class.edit', $lesson->id) }}" class="text-decoration-none">Edit</a>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;" onclick="delete_row('program-class/delete', {{ $lesson->id }}, true)">Delete</button>
                            </span>
                        </summary>
                        @include('program-class.units._lesson-resources', ['lesson' => $lesson])
                    </details>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
