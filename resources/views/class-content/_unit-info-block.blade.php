{{--
    Shared "premium" scannable display for objectives/outcomes/keywords -
    used at Course level (Program's course_objectives/course_learning_outcomes)
    and at Unit level (ProgramUnit's own fields), both on the admin Course
    Details page and the public course page, so the look is designed once.
    Expects: $info_description (string|null), $info_objectives (string|null),
    $info_outcomes (array|null), $info_keywords (array|null). All optional -
    renders nothing if every one of them is empty.

    Self-contained CSS (@once, so it's injected exactly once no matter how
    many times this partial is @include'd on one page) - this is what makes
    the partial safe to drop into a page with its own separate stylesheet,
    like the public frontend/course-detail.blade.php, without that page
    needing to know these class names exist.
--}}
@once
    @push('css')
    <style>
        .cc-cd-info-block { display: flex; flex-direction: column; gap: 0.85rem; margin: 0.6rem 0 1rem; }
        .cc-cd-info-desc { margin: 0; font-size: 0.95rem; color: #475569; }
        .cc-cd-info-objectives {
            display: flex; align-items: flex-start; gap: 0.6rem; background: #f0fdfa; border: 1px solid #99f6e4;
            border-radius: 10px; padding: 0.75rem 0.9rem; font-size: 0.93rem; color: #0f172a;
        }
        .cc-cd-info-objectives p { margin: 0; }
        .cc-cd-info-ico { font-size: 1.1rem; flex-shrink: 0; }
        .cc-cd-outcome-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.55rem;
        }
        .cc-cd-outcome-card {
            display: flex; align-items: flex-start; gap: 0.5rem; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 8px; padding: 0.55rem 0.7rem; font-size: 0.88rem; color: #1e293b;
        }
        .cc-cd-outcome-check {
            flex-shrink: 0; width: 18px; height: 18px; border-radius: 50%; background: #dcfce7; color: #15803d;
            font-size: 0.7rem; font-weight: 800; display: flex; align-items: center; justify-content: center; margin-top: 1px;
        }
        .cc-cd-keyword-row { display: flex; flex-wrap: wrap; gap: 0.4rem; }
        .cc-cd-keyword-pill {
            font-size: 0.78rem; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #e2e8f0;
            border-radius: 999px; padding: 0.2rem 0.65rem;
        }
    </style>
    @endpush
@endonce

@php
    $info_outcomes = $info_outcomes ?? [];
    $info_keywords = $info_keywords ?? [];
@endphp

@if (!empty($info_description) || !empty($info_objectives) || !empty($info_outcomes) || !empty($info_keywords))
    <div class="cc-cd-info-block">
        @if (!empty($info_description))
            <p class="cc-cd-info-desc">{{ $info_description }}</p>
        @endif

        @if (!empty($info_objectives))
            <div class="cc-cd-info-objectives">
                <span class="cc-cd-info-ico">&#127919;</span>
                <p>{{ $info_objectives }}</p>
            </div>
        @endif

        @if (!empty($info_outcomes))
            <div class="cc-cd-outcome-grid">
                @foreach ($info_outcomes as $outcome)
                    <div class="cc-cd-outcome-card">
                        <span class="cc-cd-outcome-check">&#10003;</span>
                        <span>{{ $outcome }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        @if (!empty($info_keywords))
            <div class="cc-cd-keyword-row">
                @foreach ($info_keywords as $keyword)
                    <span class="cc-cd-keyword-pill">{{ $keyword }}</span>
                @endforeach
            </div>
        @endif
    </div>
@endif
