{{--
    Read-only Resources block for a Module's or Unit's own materials (e.g.
    "Module 1.4 test", "Unit 1 test"/"Final assessment") on Course Details -
    same split-pane preview as a Lesson's own Resources section
    (_program-class-lesson.blade.php), just without that one's "Add
    resource" form, since adding/deleting these happens on Units & Modules
    only (same rule lesson-level Resources already follows here). Expects
    $materials (a Collection of ProgramClassMaterial, not yet filtered by
    visibility), $ownerLabel ("Module resources"/"Unit resources" - kept
    distinct from a lesson's own "Resources" pill so this clearly reads as
    coming after the lessons, not as part of whichever one happens to
    render right above it), and reads $cd_is_admin from the parent page's
    own scope.
--}}
@if ($materials->isNotEmpty())
    <details class="cc-cd-sub" data-section="materials" open>
        <summary>
            <span class="cc-cd-section-pill cc-cd-section-pill--resources">{{ $ownerLabel ?? 'Resources' }}</span>
            <span class="cc-cd-sub-count">{{ $materials->count() }}</span>
            <span class="cc-cd-sub-chev">&#9662;</span>
        </summary>
        <div class="cc-cd-sub-body">
            <div class="cc-cd-res-split">
                <div class="cc-cd-res-list-col">
                    <ul class="cc-cd-res-list">
                        @foreach ($materials->sortBy('sort_order') as $m)
                            @if ($cd_is_admin || $m->visible_to_staff)
                                <li class="cc-cd-res-item">
                                    <button type="button" class="cc-cd-res-btn" aria-pressed="false" data-preview-url="{{ route('program-class-material.preview-url', $m->id) }}">
                                        <span class="cc-cd-ico">{{ $m->storage_key ? '📄' : ($m->url ? '🔗' : '📝') }}</span>
                                        <span class="cc-cd-res-name">{{ \App\Models\WebsiteSetup\ProgramClassMaterial::displayLabel($m->label) }}</span>
                                    </button>
                                    @if (($m->storage_key || $m->url) && ($cd_is_admin || $m->allow_download_staff))
                                        <a class="cc-cd-download-btn" href="{{ $m->downloadUrl() }}" target="_blank" rel="noopener" title="Download"><i class="fa-solid fa-circle-down"></i></a>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
                <div class="cc-cd-res-preview-col">
                    <div class="cc-cd-preview-panel cc-cd-preview-panel--empty">
                        <p class="cc-cd-preview-msg">Select a resource on the left to preview it here.</p>
                    </div>
                </div>
            </div>
        </div>
    </details>
@endif
