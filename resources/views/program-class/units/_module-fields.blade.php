@php
    $m = $module ?? null;
    $field = fn ($name, $default = '') => old($name, $m ? ($m->{$name} ?? $default) : $default);
@endphp

<div class="row">
    <div class="col-md-8 mb-2">
        <label class="form-label">Title</label>
        <input class="form-control ot-input" name="title" maxlength="150" value="{{ $field('title') }}" placeholder="e.g. Getting started: code, characters and events" required>
    </div>
    <div class="col-md-4 mb-2">
        <label class="form-label">Order</label>
        <input type="number" min="0" class="form-control ot-input" name="sort_order" value="{{ $field('sort_order', 0) }}">
    </div>
    <div class="col-md-12 mb-2">
        <label class="form-label">Description</label>
        <textarea class="form-control ot-textarea" name="description" rows="2">{{ $field('description') }}</textarea>
    </div>
</div>
