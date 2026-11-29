@php
    $u = $unit ?? null;
    $field = fn ($name, $default = '') => old($name, $u ? ($u->{$name} ?? $default) : $default);
    $linesField = fn ($name) => old($name, $u && $u->{$name} ? implode("\n", (array) $u->{$name}) : '');
@endphp

<div class="row">
    <div class="col-md-8 mb-2">
        <label class="form-label">Title</label>
        <input class="form-control ot-input" name="title" maxlength="150" value="{{ $field('title') }}" placeholder="e.g. Coding Foundations Through Animation and Stories" required>
    </div>
    <div class="col-md-4 mb-2">
        <label class="form-label">Order</label>
        <input type="number" min="0" class="form-control ot-input" name="sort_order" value="{{ $field('sort_order', 0) }}">
    </div>
    <div class="col-md-12 mb-2">
        <label class="form-label">Description</label>
        <textarea class="form-control ot-textarea" name="description" rows="2" placeholder="What this unit covers">{{ $field('description') }}</textarea>
    </div>
    <div class="col-md-12 mb-2">
        <label class="form-label">Objectives</label>
        <textarea class="form-control ot-textarea" name="objectives" rows="2" placeholder="e.g. Explain core coding concepts using story examples | Build and debug scripts...">{{ $field('objectives') }}</textarea>
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">Outcomes</label>
        <textarea class="form-control ot-textarea" name="outcomes" rows="4" placeholder="One outcome per line">{{ $linesField('outcomes') }}</textarea>
        <small class="text-secondary">One item per line</small>
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">Keywords</label>
        <textarea class="form-control ot-textarea" name="keywords" rows="4" placeholder="One keyword per line">{{ $linesField('keywords') }}</textarea>
        <small class="text-secondary">One item per line</small>
    </div>
    <div class="col-md-12 mt-2 mb-1">
        <strong style="font-size: 13px;">End-of-unit project (optional, shown at the end of this unit)</strong>
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">Project title</label>
        <input class="form-control ot-input" name="end_of_unit_project_title" maxlength="150" value="{{ $field('end_of_unit_project_title') }}">
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label">Project link (optional)</label>
        <input class="form-control ot-input" name="end_of_unit_project_link_url" maxlength="500" value="{{ $field('end_of_unit_project_link_url') }}">
    </div>
    <div class="col-md-12 mb-2">
        <label class="form-label">Project description</label>
        <textarea class="form-control ot-textarea" name="end_of_unit_project_description" rows="2">{{ $field('end_of_unit_project_description') }}</textarea>
    </div>
</div>
