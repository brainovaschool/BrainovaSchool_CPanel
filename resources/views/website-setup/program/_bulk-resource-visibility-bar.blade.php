{{--
    Programs list's own extra bulk-action row, alongside the shared
    Activate/Deactivate/Delete Selected bar above it (backend.partials.
    bulk-actions-bar) - same checkbox selection, but applies one of a
    Resource's 4 visibility/download switches to EVERY resource across the
    selected courses' lessons/modules/units at once. The course-wide
    counterpart to the per-lesson/per-module bulk buttons already on each
    course's own Units & Modules page (see resources/views/program-class/
    units/_lesson-resources.blade.php and _unit-card.blade.php, and
    ProgramClassMaterialController::bulkSetVisibility()).

    Turning a switch on/off here only changes whether a resource is
    OFFERED at all - a student still only ever sees it if they're enrolled
    in that course, and staff only if they're assigned to teach it, same
    as the per-resource toggle already works. This never touches
    enrollment/assignment itself.
--}}
<div class="d-none align-items-center gap-2 mb-3 p-2 border rounded flex-wrap" id="bulkResourceVisBar">
    <span class="me-2"><strong id="bulkResourceVisCount">0</strong> selected &mdash; resources:</span>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('students', 1)">Show all to students</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('students', 0)">Hide all from students</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('staff', 1)">Show all to staff</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('staff', 0)">Hide all from staff</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('download', 1)">Allow downloads (students)</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('download', 0)">Block downloads (students)</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('download_staff', 1)">Allow downloads (staff)</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulk_resource_visibility('download_staff', 0)">Block downloads (staff)</button>
</div>

@push('script')
<script>
(function () {
    function bulkResourceVisSelectedIds() {
        return $('.bulk-row-checkbox:checked').map(function () { return $(this).val(); }).get();
    }

    function bulkResourceVisToggleBar() {
        var n = bulkResourceVisSelectedIds().length;
        $('#bulkResourceVisCount').text(n);
        if (n > 0) {
            $('#bulkResourceVisBar').removeClass('d-none').addClass('d-flex');
        } else {
            $('#bulkResourceVisBar').addClass('d-none').removeClass('d-flex');
        }
    }

    // Deferred, not called directly: on a #bulkSelectAll change, the
    // generic handler in backend.partials.bulk-actions-ajax (bound
    // AFTER this one, since this partial renders earlier on the page)
    // is the one that actually sets every row checkbox's checked state
    // - it never fires a 'change' event per row, only #bulkSelectAll's
    // own event fires. Reading the row checkboxes synchronously here
    // would run before that happens and see the stale, pre-update
    // state. A 0ms timeout runs after every same-tick handler has
    // finished, so the count is always read after they're all updated -
    // correct regardless of which script happened to bind first.
    $(document).on('change', '.bulk-row-checkbox, #bulkSelectAll', function () {
        setTimeout(bulkResourceVisToggleBar, 0);
    });

    window.bulk_resource_visibility = function (field, value) {
        var ids = bulkResourceVisSelectedIds();
        if (!ids.length) return;

        $.ajax({
            type: 'POST',
            dataType: 'json',
            data: { ids: ids, field: field, value: value },
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            url: "{{ route('program.bulk-resource-visibility') }}",
        }).done(function (response) {
            Swal.fire({
                icon: response[1],
                title: response[2],
                text: response[0],
                showCloseButton: true,
                confirmButtonText: response[3],
            });
        }).fail(function () {
            Swal.fire('{{ ___('common.opps') }}...', '{{ ___('common.something_went_wrong_with_ajax') }}', 'error');
        });
    };
})();
</script>
@endpush
