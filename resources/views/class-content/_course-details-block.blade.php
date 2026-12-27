{{--
    Shared by all 4 category Overview pages' Course Details section.
    Expects: $courseOptions (Program collection, id+title, for the
    dropdown), $selectedProgram (Program model or null, with teachers
    eager loaded), $contentModules (ClassContentModule collection with
    lessons.materials/activities/outcomes/homeworks eager loaded),
    $homeworkStats (array keyed by homework id -> submitted/awaiting_marks/
    graded, from HomeworkRepository::getSubmissionStatsForHomeworks()).

    Reuses the real Homework tab's own classes (.hw-type-pill, and - inside
    a .hw-gamified wrapper - .hw-sub-mini*/.hw-btn-grade*) rather than
    recreating them, so this looks like "more of the Homework tab", not a
    reinterpretation of it. Loads homework-teacher-gamified.css itself via
    @once so each parent view doesn't have to remember to.
--}}
@once
    @push('css')
    <link rel="stylesheet" href="{{ global_asset('backend/assets/css/homework-teacher-gamified.css') }}">
    @endpush
    {{-- Provides the delete_row() JS the delete button below calls - the
         same confirm-then-ajax-delete helper used everywhere else in the
         admin dashboard. --}}
    @include('backend.partials.delete-ajax')
@endonce

{{-- Clicking a lesson's icon chip (📎 ❓ 🏆 ✏️ 🎯) opens that lesson and
     shows ONLY the matching section, instead of the chip being purely
     decorative. Opening the row any other way (title, chevron) resets it
     back to showing everything. Event-delegated once for the whole page,
     since lessons from both sources (Program Classes and Class Content)
     share the same .cc-cd-lesson/.cc-cd-sub markup. --}}
@once
    @push('script')
    <script>
    (function () {
        document.addEventListener('click', function (e) {
            var chip = e.target.closest('.cc-cd-chip[data-target]');
            if (chip) {
                e.preventDefault();
                e.stopPropagation();
                var details = chip.closest('details.cc-cd-lesson');
                if (!details) { return; }
                details.open = true;
                var target = chip.getAttribute('data-target');
                var matched = null;
                details.querySelectorAll('.cc-cd-sub[data-section]').forEach(function (sec) {
                    var isMatch = sec.getAttribute('data-section') === target;
                    sec.open = isMatch;
                    if (isMatch) { matched = sec; }
                });
                if (matched) {
                    matched.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return;
            }

            var summary = e.target.closest('.cc-cd-lesson-summary');
            if (summary) {
                var row = summary.closest('details.cc-cd-lesson');
                if (row && !row.open) {
                    row.querySelectorAll('.cc-cd-sub[data-section]').forEach(function (sec) {
                        sec.open = true;
                    });
                }
            }
        });
    })();
    </script>
    @endpush
@endonce

{{-- Each lesson's Resources list is a split pane: a column of resource
     buttons on the left, one shared preview window on the right. Clicking
     a button fetches {program-class,class-content}-material.preview-url
     (see FilePreviewService) and renders the result into that lesson's own
     preview pane - a PDF/image shows inline, Office files embed via
     Microsoft's free Office Online Viewer. Delegated once for the whole
     page, same reasoning as the chip click handler above; scoped per
     lesson via the nearest .cc-cd-res-split ancestor, since a page can have
     many lessons each with their own resources + preview pane. --}}
@once
    @push('script')
    <script>
    (function () {
        function clearPanel(panel) {
            while (panel.firstChild) { panel.removeChild(panel.firstChild); }
        }

        function showMessage(panel, text, loading) {
            clearPanel(panel);
            panel.classList.remove('cc-cd-preview-panel--slides');
            var p = document.createElement('p');
            p.className = loading ? 'cc-cd-preview-loading' : 'cc-cd-preview-msg';
            p.textContent = text;
            panel.appendChild(p);
        }

        // A teacher's own note on this resource (see ProgramClassMaterial::
        // description) - shown above whatever else the preview resolves to,
        // or on its own for a resource that's pure instructions.
        function appendDescription(panel, description) {
            if (!description) { return; }
            var p = document.createElement('p');
            p.className = 'cc-cd-preview-desc';
            p.textContent = description;
            panel.appendChild(p);
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.cc-cd-res-btn');
            if (!btn) { return; }
            e.preventDefault();

            var split = btn.closest('.cc-cd-res-split');
            var panel = split ? split.querySelector('.cc-cd-preview-panel') : null;
            if (!panel) { return; }

            split.querySelectorAll('.cc-cd-res-btn[aria-pressed="true"]').forEach(function (other) {
                other.setAttribute('aria-pressed', 'false');
            });
            btn.setAttribute('aria-pressed', 'true');

            showMessage(panel, 'Loading preview…', true);

            fetch(btn.getAttribute('data-preview-url'), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    clearPanel(panel);
                    panel.classList.remove('cc-cd-preview-panel--slides');

                    if (data.type === 'pdf' || data.type === 'office' || data.type === 'slides' || data.type === 'video') {
                        // Slides get a slide-shaped (16:9), width-capped box
                        // instead of the full-column-wide one pdf/office/
                        // video use - see FilePreviewService's
                        // PRESENTATION_EXTENSIONS.
                        panel.classList.toggle('cc-cd-preview-panel--slides', data.type === 'slides');
                        appendDescription(panel, data.description);
                        var frame = document.createElement('iframe');
                        frame.src = data.url;
                        if (data.type === 'video') { frame.setAttribute('allowfullscreen', ''); }
                        panel.appendChild(frame);
                    } else if (data.type === 'image') {
                        appendDescription(panel, data.description);
                        var img = document.createElement('img');
                        img.src = data.url;
                        img.alt = '';
                        panel.appendChild(img);
                    } else if (data.type === 'video_file') {
                        appendDescription(panel, data.description);
                        var video = document.createElement('video');
                        video.src = data.url;
                        video.controls = true;
                        video.style.maxWidth = '100%';
                        video.style.maxHeight = '100%';
                        panel.appendChild(video);
                    } else if (data.type === 'link') {
                        appendDescription(panel, data.description);
                        var a = document.createElement('a');
                        a.href = data.url;
                        a.target = '_blank';
                        a.rel = 'noopener';
                        a.className = 'cc-cd-preview-open-link';
                        a.textContent = 'Open link ↗';
                        panel.appendChild(a);
                    } else if (data.type === 'text') {
                        appendDescription(panel, data.description);
                        if (!data.description) {
                            showMessage(panel, 'No instructions added for this resource yet.');
                        }
                    } else if (data.type === 'denied') {
                        showMessage(panel, "Your role doesn't have access to preview this file.");
                    } else {
                        appendDescription(panel, data.description);
                        var p = document.createElement('p');
                        p.className = 'cc-cd-preview-msg';
                        p.textContent = "This file type can't be previewed here — use Download instead.";
                        panel.appendChild(p);
                    }
                })
                .catch(function () {
                    showMessage(panel, "Couldn't load the preview. Try Download instead.");
                });
        });
    })();
    </script>
    @endpush
@endonce

{{-- The "Add resource" mini-form's file picker - same ".ot_fileUploader"
     Browse-button pattern as program-class/_form.blade.php: the theme's own
     main.js hides every <input type="file"> on the page, so the visible
     placeholder + Browse button are what actually trigger it. --}}
@once
    @push('script')
    <script>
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
    </script>
    @endpush
@endonce

{{-- Release-to-students toggle, for both a generic Material
     (program-class-material.toggle-visibility) and a lesson's own Project/
     Quiz/Worksheet/Assignment (program-class-file.toggle-visibility) - same
     markup/class for both (see .cc-cd-release-switch above), just a
     different data-toggle-url, so one delegated handler covers both. --}}
@once
    @push('script')
    <script>
    (function () {
        document.addEventListener('change', function (e) {
            var cb = e.target.closest('.cc-cd-release-toggle');
            if (!cb) return;
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var label = cb.closest('.cc-cd-release-switch')?.querySelector('.cc-cd-release-label');
            var field = cb.getAttribute('data-toggle-field');
            cb.disabled = true;
            fetch(cb.getAttribute('data-toggle-url'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: field ? ('field=' + encodeURIComponent(field)) : '',
            })
            .then(function (r) { if (!r.ok) throw new Error('toggle failed'); return r.json(); })
            .then(function (data) {
                var visible = data.visible !== undefined ? data.visible : data.is_visible;
                cb.checked = !!visible;
                if (label) {
                    label.textContent = cb.checked ? 'Show' : 'Hide';
                    // This saves instantly on every click - there's no
                    // separate "Save" button - but a checkbox flipping alone
                    // is easy to miss, so say so plainly right next to it.
                    var note = document.createElement('span');
                    note.textContent = ' Saved';
                    note.style.color = '#16a34a';
                    note.style.fontWeight = '700';
                    var switchEl = cb.closest('.cc-cd-release-switch');
                    (switchEl || label).appendChild(note);
                    setTimeout(function () { note.remove(); }, 1500);
                }
                cb.disabled = false;
            })
            .catch(function () {
                cb.checked = !cb.checked;
                cb.disabled = false;
                alert('Could not save - please try again.');
            });
        });
    })();
    </script>
    @endpush
@endonce

{{-- Pencil icon next to a Resource's name - fixes a typo or renames it
     without going through the Upload-a-replacement review queue (see
     ProgramClassMaterialController::updateLabel()). window.prompt() keeps
     this simple - same precedent as the plain confirm() this page already
     uses for Delete. --}}
@once
    @push('script')
    <script>
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.cc-cd-rename-btn');
        if (!btn) return;
        var row = btn.closest('.cc-cd-res-item');
        var nameEl = row ? row.querySelector('.cc-cd-res-name') : null;
        if (!nameEl) return;

        var current = nameEl.textContent.trim();
        var next = window.prompt('Rename this resource:', current);
        if (next === null) return;
        next = next.trim();
        if (!next || next === current) return;

        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        fetch(btn.getAttribute('data-rename-url'), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'label=' + encodeURIComponent(next),
        }).then(function (r) { if (!r.ok) throw new Error('rename failed'); return r.json(); })
          .then(function (data) { nameEl.textContent = data.label; })
          .catch(function () { alert('Could not rename - please try again.'); });
    });
    </script>
    @endpush
@endonce

{{-- "Grade" checkbox + its max-marks number, right next to a Resource's
     name - turns it into a gradable item students submit work for (see
     ProgramClassMaterialController::setGradable()). Same fetch-on-change
     pattern as Units & Modules' own gradable-toggle-checkbox. --}}
@once
    @push('script')
    <script>
    (function () {
        // Digits only, as the user types - a max-marks value is always a
        // whole number here, so strip anything else (decimal point
        // included) rather than rejecting the keystroke after the fact.
        document.addEventListener('input', function (e) {
            if (!e.target.classList.contains('cc-cd-gradable-marks')) return;
            var digitsOnly = e.target.value.replace(/[^0-9]/g, '');
            if (digitsOnly !== e.target.value) { e.target.value = digitsOnly; }
        });

        document.addEventListener('change', function (e) {
            if (!e.target.classList.contains('cc-cd-gradable-toggle') && !e.target.classList.contains('cc-cd-gradable-marks')) return;

            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var row = e.target.closest('.cc-cd-res-item');
            var checkbox = row ? row.querySelector('.cc-cd-gradable-toggle') : null;
            var marksInput = row ? row.querySelector('.cc-cd-gradable-marks') : null;
            var url = e.target.getAttribute('data-gradable-url');
            if (!checkbox || !url) return;

            if (marksInput) {
                marksInput.style.display = checkbox.checked ? 'inline-block' : 'none';
            }

            var body = new URLSearchParams();
            body.append('is_gradable', checkbox.checked ? '1' : '0');
            body.append('max_marks', marksInput ? (marksInput.value || '') : '');

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: body.toString(),
            }).then(function (r) {
                if (!r.ok) { throw new Error('Request failed'); }
                return r.json();
            }).then(function () {
                var label = checkbox.closest('.cc-cd-gradable-check');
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
    })();
    </script>
    @endpush
@endonce

@php
    // The 4 parent Overview controllers put everything into $data (e.g.
    // $data['courseOptions']) rather than passing bare variables, and
    // @include shares the parent view's scope as-is - so this reads
    // straight from $data rather than from top-level variables that were
    // never actually set.
    $cd_options  = $data['courseOptions'] ?? collect();
    $cd_selected = $data['selectedProgram'] ?? null;
    $cd_modules  = $data['contentModules'] ?? collect();
    $cd_stats    = $data['homeworkStats'] ?? [];
    $cd_typeKey  = ['homework' => 'hw', 'quiz' => 'quiz', 'project' => 'project', 'activity' => 'activity', 'game' => 'game', 'assignment' => 'assignment'];

    // Program Classes: the newer, simpler way to add a course's classes
    // (teacher fills them in directly, no Class/Section/Subject link
    // needed) - meant to eventually replace the Class Content list above.
    $cd_viewer = auth()->user();
    $cd_is_admin = (int) ($cd_viewer->role_id ?? 0) === 1;
    $cd_viewer_staff_id = !$cd_is_admin ? ($cd_viewer->staff->id ?? null) : null;
    $cd_can_manage = $cd_selected && ($cd_is_admin || ($cd_viewer_staff_id && $cd_selected->teachers->contains('id', $cd_viewer_staff_id)));
    $cd_program_classes = $cd_selected ? $cd_selected->programClasses : collect();

    // A Coordinator reviews inline right here instead of a separate page -
    // same format the teacher sees, just with Approve / Request changes
    // instead of Edit / Submit. Scoped to lessons created by teachers this
    // coordinator actually oversees (Staff::coordinatees()).
    $cd_is_coordinator = !$cd_is_admin && $cd_viewer_staff_id && hasPermission('class_content_coordinator_review');
    $cd_coordinatee_ids = $cd_is_coordinator ? $cd_viewer->staff->coordinatees->pluck('id')->all() : [];

    // A "Head" (or any non-Admin) granted class_content_approve stands
    // in for Admin on the final decision - same permission that already
    // gates /class-content-admin's routes and sidebar link, just never
    // checked here before (this block hardcoded $cd_is_admin instead).
    $cd_can_approve = $cd_is_admin || hasPermission('class_content_approve');

    // The raw Units & Modules builder (add/reorder lessons, delete, change
    // the course's structure) is an Admin/Head tool, not something a
    // regular teacher should see here - they manage a lesson's own content
    // (Resources, upload-a-replacement) right on this page instead, via
    // $cd_can_manage above. Keeps "Manage lessons" out of the teacher's
    // Course Details without touching anything $cd_can_manage still gates.
    $cd_can_manage_units = $cd_can_approve;
@endphp

<div class="cc-cd">
    <div class="cc-cd-card">
        <p class="cc-cd-label">Course</p>
        @if ($cd_options->isEmpty())
            <p class="text-secondary mb-0" style="font-size: 15px;">No courses in this category yet.</p>
        @else
            <form method="GET" class="cc-cd-select-form">
                <select name="program" class="cc-cd-select" onchange="this.form.submit()">
                    @foreach ($cd_options as $opt)
                        <option value="{{ $opt->id }}" {{ $cd_selected && (int) $cd_selected->id === (int) $opt->id ? 'selected' : '' }}>{{ $opt->title }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if ($cd_selected)
        <div class="cc-cd-card">
            <div class="cc-cd-meta-grid">
                @if ($cd_selected->age_range)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Ages</p><p class="cc-cd-meta-value">{{ $cd_selected->age_range }}</p></div>
                @endif
                @if ($cd_selected->skill_level_text)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Skill level</p><p class="cc-cd-meta-value">{{ $cd_selected->skill_level_text }}</p></div>
                @endif
                @if ($cd_selected->duration)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Duration</p><p class="cc-cd-meta-value">{{ $cd_selected->duration }}</p></div>
                @endif
                @if ($cd_selected->start_date)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Starts</p><p class="cc-cd-meta-value">{{ $cd_selected->start_date->format('d M Y') }}</p></div>
                @endif
                @if ($cd_selected->end_date)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Ends</p><p class="cc-cd-meta-value">{{ $cd_selected->end_date->format('d M Y') }}</p></div>
                @endif
                @if ($cd_selected->class_days)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Days</p><p class="cc-cd-meta-value">{{ $cd_selected->class_days }}</p></div>
                @endif
                @if ($cd_selected->class_time)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Time</p><p class="cc-cd-meta-value">{{ $cd_selected->class_time }}</p></div>
                @endif
                @if ($cd_selected->lessons)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Classes</p><p class="cc-cd-meta-value">{{ $cd_selected->lessons }}</p></div>
                @endif
                @if ($cd_selected->classes_per_week)
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Classes per week</p><p class="cc-cd-meta-value">{{ $cd_selected->classes_per_week }}/week</p></div>
                @endif
                @if ($cd_selected->teachers->isNotEmpty())
                    <div class="cc-cd-meta-item"><p class="cc-cd-meta-label">Instructor</p><p class="cc-cd-meta-value">{{ $cd_selected->teachers->map(fn ($t) => trim($t->first_name . ' ' . $t->last_name))->join(', ') }}</p></div>
                @endif
                @if ($cd_selected->status_label_text)
                    <div class="cc-cd-meta-item">
                        <p class="cc-cd-meta-label">Status</p>
                        <p class="cc-cd-meta-value"><span class="cc-cd-status-pill cc-cd-status-pill--{{ $cd_selected->status_label }}">{{ $cd_selected->status_label_text }}</span></p>
                    </div>
                @endif
            </div>
        </div>

        <div class="cc-cd-card">
            <div class="cc-cd-head-row">
                <p class="cc-cd-label mb-0">Course Overview</p>
                <div class="d-flex align-items-center gap-3">
                    @if ($cd_can_manage_units)
                        <a class="cc-cd-manage-link" href="{{ route('program-unit.index', $cd_selected->id) }}"><i class="fa-solid fa-layer-group"></i> Manage lessons (Units &amp; Modules)</a>
                    @endif
                    @if ($cd_is_admin)
                        <a class="cc-cd-manage-link" href="{{ route('program.edit', $cd_selected->id) }}">Manage in Website Setup <i class="fa-solid fa-arrow-right"></i></a>
                    @endif
                </div>
            </div>

            @include('class-content._unit-info-block', [
                'info_description' => null,
                'info_objectives'  => $cd_selected->course_objectives ?? null,
                'info_outcomes'    => $cd_selected->course_learning_outcomes ?? null,
                'info_keywords'    => null,
            ])

            @include('class-content._live-classes-block', ['program' => $cd_selected, 'canManage' => $cd_can_manage || $cd_is_admin])

            @php $cd_num = 0; @endphp

            @php
                // Group this program's lessons by Unit -> Module, falling
                // back to a flat list for any lesson with no program_module_id
                // (every lesson from before this screen existed, or any
                // program that hasn't been organised into units yet) - see
                // ProgramUnitController for where units/modules are managed.
                $cd_units = $cd_selected->units ?? collect();
                $cd_grouped_lesson_ids = collect();
                foreach ($cd_units as $cd_unit) {
                    foreach ($cd_unit->modules as $cd_module) {
                        $cd_grouped_lesson_ids = $cd_grouped_lesson_ids->merge(
                            $cd_program_classes->where('program_module_id', $cd_module->id)->pluck('id')
                        );
                    }
                }
                $cd_unassigned_classes = $cd_program_classes->whereNotIn('id', $cd_grouped_lesson_ids->all())->values();

                // "Curriculum overview" is a whole-course resource, not one
                // lesson's or one unit's - wherever it got uploaded (a
                // lesson, a Module, a Unit), show it once at the very top
                // of the page instead of wherever it's literally attached.
                // It's left out of the Unit/Module Resources lists below
                // (passed through _owner-resources-block's $materials) and
                // out of each lesson's own list (_program-class-lesson.blade.php
                // does the same check itself since it isn't passed a filtered
                // collection here).
                $cd_isCurriculumOverview = fn ($label) => trim(strtolower((string) $label)) === 'curriculum overview';
                $cd_overviewMaterials = collect();

                // A "Module 1.1 test" (and its "... - Teacher Notes" pair)
                // is a Module-level resource, same idea as a Unit test -
                // but unlike a Unit test, these keep getting added directly
                // to one of the Module's own lessons instead of to the
                // Module itself, so they show up stuck inside that lesson's
                // Resources instead of after all its lessons like a Unit
                // test correctly does. Matched by label (not by where it's
                // actually attached) so this is fixed for every course and
                // every Module regardless of which lesson it landed on -
                // excluded from that lesson's own list (_program-class-
                // lesson.blade.php does the same check) and folded into the
                // Module's own Resources below instead.
                $cd_isModuleLevelTest = fn ($label) => (bool) preg_match('/^module\s+\d+(\.\d+)*\s+test\b/i', trim((string) $label));
                foreach ($cd_units as $cd_ov_unit) {
                    $cd_overviewMaterials = $cd_overviewMaterials
                        ->merge($cd_ov_unit->materials->filter(fn ($m) => $cd_isCurriculumOverview($m->label)))
                        ->merge($cd_ov_unit->modules->flatMap(fn ($mod) => $mod->materials)->filter(fn ($m) => $cd_isCurriculumOverview($m->label)));
                }
                foreach ($cd_program_classes as $cd_ov_pc) {
                    $cd_overviewMaterials = $cd_overviewMaterials->merge($cd_ov_pc->materials->filter(fn ($m) => $cd_isCurriculumOverview($m->label)));
                }
            @endphp

            @if ($cd_overviewMaterials->isNotEmpty())
                <div class="cc-cd-card">
                    <div class="cc-cd-head-row">
                        <p class="cc-cd-label mb-0">📌 Curriculum overview</p>
                    </div>
                    <ul class="cc-cd-res-list">
                        @foreach ($cd_overviewMaterials as $m)
                            <li class="cc-cd-res-item-wrap">
                                <div class="cc-cd-res-item">
                                    <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('program-class-material.preview-url', $m->id) }}">
                                        <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : ($m->url ? '🔗' : '📝') }}</span>
                                        <span class="cc-cd-res-name">{{ \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($m->label) }}</span>
                                    </button>
                                    @if (($m->storage_key || $m->url) && ($cd_is_admin || $m->allow_download_staff))
                                        <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener" title="Download"><i class="fa-solid fa-circle-down"></i></a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($cd_units->isNotEmpty())
                @foreach ($cd_units as $cd_unit)
                    <details class="cc-cd-unit" open>
                        <summary class="cc-cd-unit-summary">
                            <span class="cc-cd-unit-label">Unit {{ $loop->iteration }}</span>
                            <span class="cc-cd-unit-title">{{ $cd_unit->title }}</span>
                            <span class="cc-cd-lesson-chev">&#9662;</span>
                        </summary>
                        <div class="cc-cd-unit-body">
                            @include('class-content._unit-info-block', [
                                'info_description' => $cd_unit->description,
                                'info_objectives'  => $cd_unit->objectives,
                                'info_outcomes'    => $cd_unit->outcomes,
                                'info_keywords'    => $cd_unit->keywords,
                            ])

                            @foreach ($cd_unit->modules as $cd_module)
                                @php $cd_module_lessons = $cd_program_classes->where('program_module_id', $cd_module->id)->values(); @endphp
                                @if ($cd_module_lessons->isNotEmpty() || $cd_module->materials->isNotEmpty())
                                    <details class="cc-cd-module" open>
                                        <summary class="cc-cd-module-summary">
                                            <span class="cc-cd-module-title">{{ $cd_module->title }}</span>
                                            <span class="cc-cd-lesson-chev">&#9662;</span>
                                        </summary>
                                        <div class="cc-cd-module-body">
                                            @foreach ($cd_module_lessons as $pc)
                                                @php $cd_num++; @endphp
                                                @include('class-content._program-class-lesson')
                                            @endforeach
                                            {{-- This Module's own resources (e.g. "Module 1.4 test") -
                                                 separate from any of its lessons' own, and labelled
                                                 "Module resources" (not plain "Resources") so it never
                                                 reads as part of the lesson rendered right above it.
                                                 Also picks up a "Module ... test" that was actually
                                                 added to one of this Module's lessons instead of the
                                                 Module itself (see $cd_isModuleLevelTest above). --}}
                                            @php
                                                $cd_moduleResources = $cd_module->materials
                                                    ->reject(fn ($m) => $cd_isCurriculumOverview($m->label))
                                                    ->merge($cd_module_lessons->flatMap(fn ($cd_ml) => $cd_ml->materials)->filter(fn ($m) => $cd_isModuleLevelTest($m->label)));
                                            @endphp
                                            @include('class-content._owner-resources-block', ['materials' => $cd_moduleResources, 'ownerLabel' => 'Module resources'])
                                        </div>
                                    </details>
                                @endif
                            @endforeach

                            {{-- This Unit's own resources (e.g. "Unit 1 test", "Final
                                 assessment") - separate from any of its modules'/lessons' own,
                                 labelled "Unit resources" for the same reason as the Module's. --}}
                            @include('class-content._owner-resources-block', ['materials' => $cd_unit->materials->reject(fn ($m) => $cd_isCurriculumOverview($m->label)), 'ownerLabel' => 'Unit resources'])

                            @if ($cd_unit->hasEndOfUnitProject())
                                <div class="cc-cd-unit-project">
                                    <span class="cc-cd-section-pill cc-cd-section-pill--project">End-of-unit project</span>
                                    <p class="cc-cd-desc cc-cd-desc--sm cc-cd-sub-title mt-2">{{ $cd_unit->end_of_unit_project_title }}</p>
                                    @if ($cd_unit->end_of_unit_project_description)
                                        <p class="cc-cd-desc cc-cd-desc--sm">{{ $cd_unit->end_of_unit_project_description }}</p>
                                    @endif
                                    @if ($cd_unit->end_of_unit_project_link_url)
                                        <p class="cc-cd-desc cc-cd-desc--sm"><a href="{{ $cd_unit->end_of_unit_project_link_url }}" target="_blank" rel="noopener">Open project &rarr;</a></p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </details>
                @endforeach
            @endif

            @forelse ($cd_unassigned_classes as $pc)
                @php $cd_num++; @endphp
                @include('class-content._program-class-lesson')
            @empty
            @endforelse

            @if ($cd_program_classes->isEmpty() && (!$cd_selected->isLinkedToClassContent() || $cd_modules->isEmpty()))
                <div class="cc-cd-empty">
                    <p class="mb-1">No lessons added yet for <strong>{{ $cd_selected->title }}</strong>.</p>
                    @if ($cd_can_manage)
                        <p class="text-secondary mb-0" style="font-size: 15px;">Use "Add a lesson" above to get started.</p>
                    @elseif ($cd_is_admin && !$cd_selected->isLinkedToClassContent())
                        <p class="text-secondary mb-0" style="font-size: 15px;">
                            This program also isn't linked to Class Content - open it in <a href="{{ route('program.edit', $cd_selected->id) }}">Website Setup &rarr; Course Catalogue &rarr; Program</a> if you'd rather use that instead.
                        </p>
                    @else
                        <p class="text-secondary mb-0" style="font-size: 15px;">Ask the assigned teacher to add lessons here.</p>
                    @endif
                </div>
            @endif

            @if ($cd_selected->isLinkedToClassContent() && $cd_modules->isNotEmpty())
                @foreach ($cd_modules as $module)
                    @foreach ($module->lessons as $lesson)
                        @php $cd_num++; @endphp
                        <details class="cc-cd-lesson" {{ $cd_num === 1 ? 'open' : '' }}>
                            <summary class="cc-cd-lesson-summary">
                                <span class="cc-cd-lesson-num">{{ $cd_num }}</span>
                                <span class="cc-cd-lesson-title">
                                    {{ $lesson->title }}
                                    <small>{{ $module->title }}</small>
                                </span>
                                <span class="cc-cd-lesson-chev">&#9662;</span>
                            </summary>
                            <div class="cc-cd-lesson-body">
                                @if ($lesson->description)
                                    <p class="cc-cd-desc cc-cd-desc--sm">{{ $lesson->description }}</p>
                                @endif

                                {{-- Materials and Project share one "Resources" list+preview card
                                     (instead of Project getting its own disconnected box below) so a
                                     lesson's resources read as one consistent list no matter which
                                     field a teacher happened to use - Quiz stays a plain link next to
                                     that list (or alone, if there's nothing else) exactly as the
                                     Program Class version of this lesson already does; see
                                     _program-class-lesson.blade.php. --}}
                                @if ($lesson->materials->isNotEmpty() || $lesson->hasProject())
                                    <details class="cc-cd-sub" open>
                                        <summary>
                                            <span class="cc-cd-section-pill cc-cd-section-pill--resources">Resources</span>
                                            <span class="cc-cd-sub-count">{{ $lesson->materials->count() + ($lesson->hasProject() ? 1 : 0) }}</span>
                                            <span class="cc-cd-sub-chev">&#9662;</span>
                                        </summary>
                                        <div class="cc-cd-sub-body">
                                            <div class="cc-cd-res-split">
                                                <div class="cc-cd-res-list-col">
                                                    <ul class="cc-cd-res-list">
                                                        @foreach ($lesson->materials as $m)
                                                            <li class="cc-cd-res-item">
                                                                <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('class-content-material.preview-url', $m->id) }}">
                                                                    <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : '🔗' }}</span>
                                                                    <span class="cc-cd-res-name">{{ $m->label }}</span>
                                                                </button>
                                                                <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener" title="Download"><i class="fa-solid fa-circle-down"></i></a>
                                                            </li>
                                                        @endforeach
                                                        @if ($lesson->hasProject())
                                                            <li class="cc-cd-res-item">
                                                                <span class="cc-cd-res-btn">
                                                                    <span class="cc-cd-ico">🏆</span>
                                                                    <span class="cc-cd-res-name">
                                                                        Project: {{ $lesson->project_title }}
                                                                        @if ($lesson->project_description)
                                                                            <br><small class="cc-cd-res-desc">{{ $lesson->project_description }}</small>
                                                                        @endif
                                                                    </span>
                                                                </span>
                                                                @if ($lesson->project_link_url)
                                                                    <a class="cc-cd-download-btn" href="{{ $lesson->project_link_url }}" target="_blank" rel="noopener" title="Open"><i class="fa-solid fa-circle-down"></i></a>
                                                                @endif
                                                            </li>
                                                        @endif
                                                    </ul>
                                                    @if ($lesson->hasQuiz())
                                                        <div class="cc-cd-res-quiz-link">
                                                            <a href="{{ $lesson->quiz_link_url }}" target="_blank" rel="noopener">❓ Open quiz &rarr;</a>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="cc-cd-res-preview-col">
                                                    <div class="cc-cd-preview-panel cc-cd-preview-panel--empty">
                                                        <p class="cc-cd-preview-msg">Select a resource on the left to preview it here.</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </details>
                                @elseif ($lesson->hasQuiz())
                                    <div class="cc-cd-res-quiz-link cc-cd-res-quiz-link--alone">
                                        <a href="{{ $lesson->quiz_link_url }}" target="_blank" rel="noopener">❓ Open quiz &rarr;</a>
                                    </div>
                                @endif

                                @if ($lesson->activities->isNotEmpty())
                                    <details class="cc-cd-sub" open>
                                        <summary>
                                            <span class="cc-cd-section-pill cc-cd-section-pill--activities">Activities</span>
                                            <span class="cc-cd-sub-count">{{ $lesson->activities->count() }}</span>
                                            <span class="cc-cd-sub-chev">&#9662;</span>
                                        </summary>
                                        <div class="cc-cd-sub-body">
                                            <ul class="cc-cd-out-list">
                                                @foreach ($lesson->activities as $a)
                                                    <li>
                                                        <strong>{{ $a->title }}.</strong> {{ $a->description }}
                                                        <div class="cc-cd-activity-links">
                                                            @if ($a->storage_key || $a->link_url)
                                                                <a href="{{ $a->downloadUrl() }}" target="_blank" rel="noopener">Open &rarr;</a>
                                                            @endif
                                                            @if ($a->video_url)
                                                                <a href="{{ $a->video_url }}" target="_blank" rel="noopener">Watch video &rarr;</a>
                                                            @endif
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </details>
                                @endif

                                @if ($lesson->outcomes->isNotEmpty())
                                    <details class="cc-cd-sub" open>
                                        <summary>
                                            <span class="cc-cd-section-pill cc-cd-section-pill--outcomes">Learning outcomes</span>
                                            <span class="cc-cd-sub-count">{{ $lesson->outcomes->count() }}</span>
                                            <span class="cc-cd-sub-chev">&#9662;</span>
                                        </summary>
                                        <div class="cc-cd-sub-body">
                                            <ul class="cc-cd-out-list">
                                                @foreach ($lesson->outcomes as $o)
                                                    <li>{{ $o->outcome_text }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </details>
                                @endif

                                <details class="cc-cd-sub hw-gamified" open>
                                    <summary>
                                        <span class="cc-cd-section-pill cc-cd-section-pill--resources">📚 Homework &amp; assignments</span>
                                        <span class="cc-cd-sub-chev">&#9662;</span>
                                    </summary>
                                    <div class="cc-cd-sub-body">
                                    @if ($lesson->homeworks->isEmpty())
                                        <p class="cc-cd-empty-sub">No homework task linked to this class yet.</p>
                                    @else
                                        <div class="cc-cd-hw-wrap">
                                            @foreach ($lesson->homeworks as $hw)
                                                @php
                                                    $stats = $cd_stats[$hw->id] ?? ['submitted' => 0, 'awaiting_marks' => 0, 'graded' => 0];
                                                    $key = $cd_typeKey[$hw->task_type ?? 'homework'] ?? 'hw';
                                                @endphp
                                                <div class="cc-cd-hwrow">
                                                    <span class="hw-type-pill hw-type-pill--{{ $key }}">{{ $hw->task_type }}</span>
                                                    <span class="cc-cd-hwtitle">{{ $hw->title }}</span>
                                                    @if ($hw->submission_date)
                                                        <span class="cc-cd-hwdue">Due {{ \Carbon\Carbon::parse($hw->submission_date)->format('d M') }}</span>
                                                    @endif
                                                    @if ((int) $stats['submitted'] === 0)
                                                        <span class="hw-sub-mini hw-sub-mini--none"><i class="fa-solid fa-inbox"></i> None yet</span>
                                                    @else
                                                        <div class="hw-sub-mini-stack">
                                                            <span class="hw-sub-mini hw-sub-mini--in"><i class="fa-solid fa-paper-plane"></i> {{ $stats['submitted'] }} in</span>
                                                            @if ($stats['awaiting_marks'] > 0)
                                                                <span class="hw-sub-mini hw-sub-mini--wait"><i class="fa-solid fa-hourglass-half"></i> {{ $stats['awaiting_marks'] }} waiting</span>
                                                            @endif
                                                            @if ($stats['graded'] > 0)
                                                                <span class="hw-sub-mini hw-sub-mini--done"><i class="fa-solid fa-check"></i> {{ $stats['graded'] }} done</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                    @if (hasPermission('homework_update'))
                                                        <a href="{{ route('homework.edit', $hw->id) }}"
                                                           class="btn btn-sm {{ $stats['awaiting_marks'] > 0 ? 'hw-btn-grade hw-btn-grade--pending' : 'btn-outline-secondary hw-btn-grade' }}">
                                                            {{ $stats['awaiting_marks'] > 0 ? 'Grade ' . $stats['awaiting_marks'] : 'View' }}
                                                        </a>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    </div>
                                </details>
                            </div>
                        </details>
                    @endforeach
                @endforeach
            @endif
        </div>
    @endif
</div>

@once
    @push('css')
    <style>
        {{-- Same sky-blue "gamified" look as the Overview pages - a light
             page-wide gradient wash, with each card picking up a pale tint
             of Primary instead of flat white, so this page recolours
             alongside them with the header's theme colour picker. --}}
        .cc-cd {
            background: linear-gradient(180deg, #f8fafc 0%, #eff6ff 40%, #f8fbff 100%);
            padding: 1.1rem 1.1rem 1.5rem;
            border-radius: 18px;
        }
        .cc-cd-card {
            background: linear-gradient(145deg, #ffffff 0%, var(--bn-primary-tint-1, #f0f9ff) 100%);
            border: 1px solid var(--bn-primary-tint-border, rgba(147, 197, 253, 0.45));
            border-radius: 20px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 14px rgba(var(--bn-turquoise-rgb, 37, 99, 235), 0.05);
        }
        .cc-cd-card:last-child { margin-bottom: 0; }
        .cc-cd-label { font-size: 0.85rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #8b93a3; margin: 0 0 0.6rem; }
        .cc-cd-select {
            appearance: none;
            -webkit-appearance: none;
            width: 100%;
            max-width: 420px;
            font: inherit;
            font-size: 1.12rem;
            font-weight: 600;
            color: #0f172a;
            background: #f8f9fb url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' stroke='%235e17eb' stroke-width='2' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat right 1rem center;
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-radius: 12px;
            padding: 0.7rem 2.5rem 0.7rem 1rem;
            cursor: pointer;
        }
        .cc-cd-select:focus { outline: none; border-color: #5e17eb; box-shadow: 0 0 0 3px rgba(94, 23, 235, .12); }
        .cc-cd-meta-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 1rem 1.25rem; }
        .cc-cd-meta-label { font-size: 0.85rem; color: #8b93a3; margin: 0 0 0.15rem; }
        .cc-cd-meta-value { font-size: 1.12rem; font-weight: 700; color: #0f172a; margin: 0; }
        .cc-cd-status-pill { display: inline-block; font-size: 0.85rem; font-weight: 700; padding: 0.2rem 0.65rem; border-radius: 999px; }
        .cc-cd-status-pill--ongoing { background: #dcfce7; color: #15803d; }
        .cc-cd-status-pill--upcoming { background: #dbeafe; color: #1d4ed8; }
        .cc-cd-status-pill--coming_soon { background: #f1f5f9; color: #64748b; }
        .cc-cd-status-pill--enrolling { background: #ece4fd; color: #5e17eb; }
        .cc-cd-desc { font-size: 1.06rem; color: #475569; line-height: 1.6; margin: 0 0 0.75rem; }
        .cc-cd-desc--sm { font-size: 1rem; margin: 0.6rem 0; }
        .cc-cd-desc:last-child { margin-bottom: 0; }
        .cc-cd-highlights { margin: 0; padding-left: 1.1rem; }
        .cc-cd-highlights li { font-size: 1.04rem; color: #475569; line-height: 1.6; }
        .cc-cd-head-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 0.9rem; }
        .cc-cd-status-tag {
            display: inline-flex; align-items: center; gap: 0.35rem;
            font-size: 0.73rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;
            padding: 0.25rem 0.65rem; border-radius: 999px; flex-shrink: 0;
        }
        .cc-cd-status-tag i { width: 6px; height: 6px; border-radius: 50%; background: currentColor; display: inline-block; }
        .cc-cd-status-tag--draft { background: #f1f5f9; color: #64748b; }
        .cc-cd-status-tag--submitted { background: #dbeafe; color: #1d4ed8; }
        .cc-cd-status-tag--changes_requested { background: #fef3c7; color: #92400e; }
        .cc-cd-status-tag--coordinator_reviewed { background: #f3e8ff; color: #7e22ce; }
        .cc-cd-status-tag--approved { background: #dcfce7; color: #15803d; }
        .cc-cd-manage-row { background: #f8f9fb; border: 1px dashed var(--ot-border-basic-table, #e4e7ec); border-radius: 10px; padding: 0.65rem 0.75rem; margin-bottom: 0.75rem; }
        .cc-cd-manage-link { font-size: 0.97rem; font-weight: 600; color: #6366f1; text-decoration: none; white-space: nowrap; }
        .cc-cd-empty { border: 1.5px dashed var(--ot-border-basic-table, #e4e7ec); border-radius: 14px; padding: 1.2rem 1.4rem; }
        .cc-cd-lesson {
            border: 1px solid var(--ot-border-basic-table, #e4e7ec);
            border-left: 4px solid #cbd5e1;
            border-radius: 14px; margin-bottom: 0.65rem; overflow: hidden;
            transition: box-shadow .15s ease, border-color .15s ease;
        }
        .cc-cd-lesson:hover { box-shadow: 0 6px 18px rgba(15, 23, 42, .06); }
        .cc-cd-lesson:last-child { margin-bottom: 0; }
        .cc-cd-lesson--submitted { border-left-color: #3b82f6; }
        .cc-cd-lesson--changes_requested { border-left-color: #f59e0b; }
        .cc-cd-lesson--coordinator_reviewed { border-left-color: #a855f7; }
        .cc-cd-lesson--approved { border-left-color: #22c55e; }
        .cc-cd-lesson-summary { display: flex; align-items: center; gap: 0.75rem; padding: 0.8rem 1rem; cursor: pointer; list-style: none; font-size: 1.06rem; font-weight: 600; color: #0f172a; }
        .cc-cd-lesson-summary::-webkit-details-marker { display: none; }
        .cc-cd-lesson-num {
            width: 26px; height: 26px; border-radius: 50%;
            background: #ece4fd; color: #5e17eb;
            font-size: 0.9rem; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .cc-cd-lesson-num--submitted { background: #dbeafe; color: #1d4ed8; }
        .cc-cd-lesson-num--changes_requested { background: #fef3c7; color: #92400e; }
        .cc-cd-lesson-num--coordinator_reviewed { background: #f3e8ff; color: #7e22ce; }
        .cc-cd-lesson-num--approved { background: #dcfce7; color: #15803d; }
        .cc-cd-lesson-title { flex: 1; min-width: 0; display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem; }
        .cc-cd-lesson-title small { display: block; width: 100%; font-weight: 500; color: #8b93a3; font-size: 0.87rem; }
        .cc-cd-chip-row { display: inline-flex; gap: 0.3rem; }
        .cc-cd-chip { font-size: 0.85rem; background: #f1f5f9; color: #475569; border-radius: 999px; padding: 0.08rem 0.4rem; font-weight: 600; }
        .cc-cd-delete-btn {
            background: transparent; border: 1px solid var(--ot-border-basic-table, #e4e7ec); border-radius: 8px;
            color: #94a3b8; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;
            flex-shrink: 0; cursor: pointer; transition: color .15s ease, border-color .15s ease, background .15s ease;
        }
        .cc-cd-delete-btn:hover { color: #dc2626; border-color: #fecaca; background: #fef2f2; }
        .cc-cd-grade-btn {
            background: transparent; border: 1px solid var(--ot-border-basic-table, #e4e7ec); border-radius: 8px;
            color: #94a3b8; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;
            flex-shrink: 0; cursor: pointer; transition: color .15s ease, border-color .15s ease, background .15s ease;
        }
        .cc-cd-grade-btn:hover { color: #5e17eb; border-color: #ddd6fe; background: #f5f3ff; }
        .cc-cd-lesson-chev { color: #8b93a3; transition: transform .15s ease; flex-shrink: 0; }
        details[open] .cc-cd-lesson-chev { transform: rotate(180deg); }
        .cc-cd-lesson-body { padding: 0 1rem 1rem 3.25rem; border-top: 1px solid var(--ot-border-basic-table, #e4e7ec); }
        {{-- Each content section is its own collapsible white card (like a
             dashboard "Today's Goals" tile) - a side arrow to expand/
             collapse, only the heading pill showing while collapsed. --}}
        .cc-cd-sub {
            margin-top: 0.9rem;
            background: #fff;
            border: 1px solid #eef0f3;
            border-radius: 14px;
            box-shadow: 0 1px 2px rgba(16,24,40,.04), 0 1px 3px rgba(16,24,40,.06);
            overflow: hidden;
        }
        .cc-cd-sub > summary {
            display: flex; align-items: center; gap: 0.6rem;
            padding: 0.85rem 1.1rem;
            cursor: pointer; list-style: none;
        }
        .cc-cd-sub > summary::-webkit-details-marker { display: none; }
        .cc-cd-sub > summary .cc-cd-section-pill { margin-bottom: 0; }
        .cc-cd-sub-count {
            font-size: 0.78rem; font-weight: 700; color: #8b93a3;
            background: #f1f3f6; border-radius: 999px; padding: 0.1rem 0.5rem;
        }
        .cc-cd-sub-chev { margin-left: auto; color: #8b93a3; transition: transform .15s ease; flex-shrink: 0; }
        .cc-cd-sub[open] > summary .cc-cd-sub-chev { transform: rotate(180deg); }
        .cc-cd-sub-body { padding: 0 1.1rem 1.05rem; border-top: 1px solid #f1f3f6; padding-top: .85rem; }
        .cc-cd-sub h5 { font-size: 0.83rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #8b93a3; margin: 0 0 0.5rem; }
        .cc-cd-section-pill {
            display: inline-block;
            font-size: 0.73rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;
            padding: 0.2rem 0.55rem; border-radius: 999px; margin-bottom: 0.55rem;
        }
        .cc-cd-section-pill--resources { background: #ccfbf1; color: #0f766e; }
        .cc-cd-section-pill--activities { background: #ede9fe; color: #5b21b6; }
        .cc-cd-section-pill--outcomes { background: #e0e7ff; color: #4338ca; }
        .cc-cd-section-pill--quiz { background: #dbeafe; color: #1d4ed8; }
        .cc-cd-section-pill--project { background: #fce7f3; color: #9d174d; }
        .cc-cd-section-pill--worksheet { background: #ccfbf1; color: #0d9488; }
        .cc-cd-section-pill--assignment { background: #dbeafe; color: #2563eb; }
        .cc-cd-sub-title { display: block; font-weight: 700; color: #0f172a; }
        .cc-cd-res-list, .cc-cd-out-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.4rem; }
        .cc-cd-out-list { list-style: disc; padding-left: 1.1rem; }
        .cc-cd-res-list li { display: flex; align-items: center; gap: 0.5rem; font-size: 1rem; }
        .cc-cd-out-list li { font-size: 1rem; color: #475569; line-height: 1.5; }
        .cc-cd-ico { flex-shrink: 0; }
        {{-- Split pane: a narrower column of resource buttons on the left,
             one shared preview window on the right (kept wide so a slide
             renders at a readable size) - both the same bordered "block"
             look, and the same height (align-items:stretch makes the
             shorter one match the taller), stacking on narrow screens. --}}
        .cc-cd-res-split { display: flex; align-items: stretch; gap: 1rem; flex-wrap: wrap; }
        .cc-cd-res-list-col, .cc-cd-res-preview-col {
            border: 1px solid #e2e8f0; border-radius: 10px;
            background: #f8fafc; padding: 0.6rem;
        }
        {{-- Widened from 320px - once a Resource carries the Grade
             checkbox + marks box alongside its Show switch, 320px squeezed
             the name down to almost nothing, wrapping it one letter per
             line (see .cc-cd-res-name below). --}}
        .cc-cd-res-list-col { flex: 1 1 560px; min-width: 420px; }
        .cc-cd-res-preview-col { flex: 1 1 300px; min-width: 220px; }
        .cc-cd-res-item { display: flex; align-items: center; gap: 0.4rem; }
        .cc-cd-res-btn {
            flex: 1 1 auto; display: flex; align-items: center; gap: 0.5rem;
            min-width: 0; cursor: pointer; text-align: left;
            border: 1px solid transparent; background: transparent;
            color: #0f172a; font-weight: 700; font-size: 0.95rem;
            padding: 0.4rem 0.6rem; border-radius: 8px;
            transition: background .15s ease, border-color .15s ease;
        }
        .cc-cd-res-btn .cc-cd-res-name { overflow-wrap: anywhere; }
        .cc-cd-res-desc { display: block; font-weight: 400; color: #64748b; font-size: 0.82rem; margin-top: 2px; }
        .cc-cd-res-btn:hover { background: var(--bn-primary-tint-1, #eff6ff); }
        .cc-cd-res-btn[aria-pressed="true"] {
            background: var(--bn-primary-tint-2, #dbeafe);
            border-color: var(--bn-primary-tint-border, #bfdbfe);
        }
        {{-- Icon-only now (was a "Download"/"Open" text link) so a long
             resource name has the room instead of wrapping letter by
             letter in its narrow column - see .cc-cd-upload-summary
             below for the matching upload-side icon. --}}
        .cc-cd-download-btn { flex-shrink: 0; font-size: 1.05rem; color: #0097b2; text-decoration: none; line-height: 1; padding: 2px; }
        .cc-cd-download-btn:hover { color: #065f73; }
        {{-- Release-to-students switch - a lesson being Approved no longer
             means every resource/gradable item on it is visible, a teacher
             flips this per item (see ProgramClass::isGradableVisible() and
             ProgramClassMaterialController::toggleVisibility()). --}}
        .cc-cd-release-switch { display: inline-flex; align-items: center; gap: 6px; cursor: pointer; flex-shrink: 0; }
        .cc-cd-release-switch input { position: absolute; opacity: 0; width: 0; height: 0; }
        .cc-cd-release-track {
            position: relative; width: 32px; height: 18px; border-radius: 999px;
            background: #cbd5e1; transition: background .15s ease; flex-shrink: 0;
        }
        .cc-cd-release-track::after {
            content: ''; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px;
            border-radius: 50%; background: #fff; transition: transform .15s ease;
        }
        .cc-cd-release-switch input:checked + .cc-cd-release-track { background: #16a34a; }
        .cc-cd-release-switch input:checked + .cc-cd-release-track::after { transform: translateX(14px); }
        .cc-cd-release-switch input:disabled + .cc-cd-release-track { opacity: .6; }
        .cc-cd-release-label { font-size: 0.72rem; color: #64748b; white-space: nowrap; }
        .cc-cd-res-preview-col { display: flex; }
        .cc-cd-res-add-form {
            display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;
            margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #e2e8f0;
        }
        .cc-cd-res-add-form input[type="text"].form-control { max-width: 180px; }
        .cc-cd-res-add-form .ot_fileUploader { max-width: 220px; }
        {{-- A Resource row that also carries an "Upload a replacement" control
             and/or a pending-revision review box (see
             _program-class-lesson.blade.php) needs to stack those below its
             own row, instead of the plain single-row <li> every other
             Resource still is - block instead of flex, same as .cc-cd-sub.
             Written as "li.cc-cd-res-item-wrap", matching .cc-cd-res-list
             li's own specificity (one class + one element each), so this
             one - the later rule - is the one that actually wins; a bare
             class selector here loses the tie and silently does nothing
             (harmless today since the collapsed icon it stacks is small
             enough to look fine either way, but see the student-facing
             Course Details page's own copy of this rule for where it
             isn't). --}}
        li.cc-cd-res-item-wrap { display: block; }
        .cc-cd-rename-btn {
            flex-shrink: 0; border: 0; background: transparent; cursor: pointer;
            font-size: 0.85rem; line-height: 1; padding: 2px; opacity: .7;
        }
        .cc-cd-rename-btn:hover { opacity: 1; }
        .cc-cd-mod-badge {
            flex-shrink: 0; background: #fef3c7; color: #92400e; border: 1px solid #fde68a;
            border-radius: 999px; font-size: 0.72rem; font-weight: 700; padding: 1px 8px;
        }
        {{-- Flags a Resource a teacher has flipped to is_gradable (see
             ProgramClassMaterial::isGradable()) - students submit work for
             it and it shows up on the Grade page, same as Project/Quiz/
             Worksheet/Assignment. --}}
        .cc-cd-gradable-badge {
            flex-shrink: 0; background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe;
            border-radius: 999px; font-size: 0.72rem; font-weight: 700; padding: 1px 8px;
        }
        {{-- Interactive version of the badge above, for whoever manages this
             lesson - a checkbox instead of a read-only pill, plus the
             max-marks number it reveals (see ProgramClassMaterialController::
             setGradable()). --}}
        .cc-cd-gradable-check {
            display: inline-flex; align-items: center; gap: 4px; cursor: pointer; flex-shrink: 0;
            font-size: 0.72rem; font-weight: 700; color: #5b21b6; white-space: nowrap;
        }
        .cc-cd-gradable-marks { width: 42px; flex-shrink: 0; font-size: 0.78rem; padding: 2px 4px; }
        .cc-cd-upload-details { margin-top: 0.3rem; }
        {{-- Icon-only now (was "Upload a replacement" text) - same reason
             as .cc-cd-download-btn above. list-style/marker suppressed
             same as this file's other <summary> toggles, so it isn't a
             disclosure triangle next to an unrelated icon. --}}
        .cc-cd-upload-summary { cursor: pointer; font-size: 1.05rem; color: #0097b2; line-height: 1; padding: 2px; list-style: none; }
        .cc-cd-upload-summary::-webkit-details-marker { display: none; }
        .cc-cd-upload-summary:hover { color: #065f73; }
        .cc-cd-mod-review {
            margin-top: 0.4rem; padding: 0.5rem 0.6rem; border-radius: 8px;
            background: #fffbeb; border: 1px solid #fde68a;
        }
        .cc-cd-preview-panel {
            width: 100%; min-height: 320px; border-radius: 8px; overflow: hidden;
            background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
        .cc-cd-preview-panel iframe { width: 100%; flex: 1 1 auto; min-height: 320px; border: 0; display: block; }
        .cc-cd-preview-panel img { max-width: 100%; max-height: 100%; display: block; margin: auto; }
        .cc-cd-preview-panel video { max-width: 100%; max-height: 100%; display: block; margin: auto; }
        .cc-cd-preview-panel .cc-cd-preview-msg,
        .cc-cd-preview-panel .cc-cd-preview-loading { padding: 0.9rem 1rem; font-size: 0.9rem; color: #64748b; margin: 0; text-align: center; }
        .cc-cd-preview-panel .cc-cd-preview-desc {
            width: 100%; padding: 0.75rem 1rem; margin: 0; font-size: 0.88rem; color: #334155;
            background: #f8fafc; border-bottom: 1px solid #e2e8f0; white-space: pre-line;
        }
        .cc-cd-preview-open-link {
            display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700;
            color: #fff; background: #0097b2; padding: 0.6rem 1.2rem; border-radius: 8px; text-decoration: none;
        }
        {{-- A slide deck is 16:9 - shrink the iframe to that shape instead
             of stretching it to the full preview-window height, which
             would letterbox the embed viewer with black bars either side
             of the slide. --}}
        .cc-cd-preview-panel--slides iframe { height: auto; min-height: 0; aspect-ratio: 16 / 9; align-self: center; }
        .cc-cd-res-quiz-link {
            margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px dashed #e2e8f0;
            display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;
        }
        .cc-cd-res-quiz-link--alone { margin-top: 0; padding-top: 0; border-top: 0; }
        .cc-cd-res-quiz-link a { font-weight: 700; color: #0097b2; text-decoration: none; }
        .cc-cd-res-quiz-link a:hover { text-decoration: underline; }
        {{-- "Open quiz/project/.../activity →" etc. look like plain text
             by default (an <a> inside a colored-text parent doesn't
             automatically read as a link) - make them unmistakably
             clickable everywhere they appear. --}}
        .cc-cd-desc a, .cc-cd-res-list a, .cc-cd-out-list a, .cc-cd-activity-links a {
            color: #0097b2; font-weight: 700; text-decoration: none;
        }
        .cc-cd-desc a:hover, .cc-cd-res-list a:hover, .cc-cd-out-list a:hover, .cc-cd-activity-links a:hover {
            text-decoration: underline;
        }
        .cc-cd-activity-links { display: flex; gap: 1rem; margin-top: 0.25rem; }
        .cc-cd-pill-row { display: flex; align-items: center; gap: 0.5rem; }
        .cc-cd-hwtitle { font-size: 1rem; font-weight: 600; color: #0f172a; }
        .cc-cd-hw-wrap { display: flex; flex-direction: column; gap: 0.5rem; background: #f8f9fb; border: 1px solid var(--ot-border-basic-table, #e4e7ec); border-radius: 12px; padding: 0.55rem; }
        .cc-cd-hwrow { display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; padding: 0.5rem 0.6rem; background: #fff; border: 1px solid #edeef1; border-radius: 10px; }
        .cc-cd-hwdue { font-size: 0.87rem; color: #8b93a3; white-space: nowrap; margin-left: auto; }
        .cc-cd-empty-sub { font-size: 0.97rem; color: #8b93a3; font-style: italic; margin: 0; }

        /* Unit / Module grouping - same card-and-<details> language as
           .cc-cd-lesson/.cc-cd-sub, one level up each. */
        .cc-cd-unit {
            background: #fff; border: 1px solid #e2e8f0; border-left: 4px solid #0097b2;
            border-radius: 12px; margin-bottom: 1rem; overflow: hidden;
        }
        .cc-cd-unit-summary {
            display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.1rem;
            cursor: pointer; list-style: none; font-weight: 700; color: #0f172a;
        }
        .cc-cd-unit-summary::-webkit-details-marker { display: none; }
        .cc-cd-unit-label {
            font-size: 0.72rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase;
            color: #0e7490; background: #ecfeff; border: 1px solid #a5f3fc; border-radius: 999px;
            padding: 0.2rem 0.65rem; flex-shrink: 0;
        }
        .cc-cd-unit-title { flex: 1; min-width: 0; font-size: 1.05rem; }
        .cc-cd-unit-body { padding: 0 1.1rem 1.1rem; border-top: 1px solid #e2e8f0; }
        .cc-cd-module {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;
            margin: 0.9rem 0; overflow: hidden;
        }
        .cc-cd-module-summary {
            display: flex; align-items: center; gap: 0.6rem; padding: 0.65rem 0.9rem;
            cursor: pointer; list-style: none; font-weight: 700; font-size: 0.95rem; color: #1e293b;
        }
        .cc-cd-module-summary::-webkit-details-marker { display: none; }
        .cc-cd-module-title { flex: 1; min-width: 0; }
        .cc-cd-module-body { padding: 0 0.9rem 0.9rem; display: flex; flex-direction: column; gap: 0.75rem; }
        .cc-cd-unit-project {
            margin-top: 1rem; background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 0.9rem 1rem;
        }
        /* Objectives/outcomes/keywords ("premium" info block) CSS ships
           with its own partial file - see _unit-info-block.blade.php. */
    </style>
    @endpush
@endonce
