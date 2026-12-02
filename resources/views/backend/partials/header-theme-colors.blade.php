{{--
    The header's "Theme colours" popover (Primary/Secondary/Accent picker,
    driven by theme-colors.js + theme-picker.css) - was only ever written
    inline in the admin/teacher header (backend/partials/header.blade.php).
    Pulled out here so parent/student headers can @include the exact same
    markup instead of drifting copies. Needs theme-picker.css and
    theme-colors.js loaded on the page (see each panel's master.blade.php).
--}}
@once
    @push('css')
    <style>
        {{-- theme-picker.css's popover reads these --bn-glass-*/--bn-ink/
             --bn-muted/--bn-page-bg/--bn-shadow/--bn-track tokens, normally
             defined by aurora-glass.css's full page reskin (sidebar, cards,
             buttons etc). Admin and student already load that whole
             stylesheet, so this just re-declares the same values there -
             but the parent panel never did (and shouldn't just to get this
             one popover working), so this is the only place those tokens
             exist for it. Values copied verbatim from aurora-glass.css's
             :root/.dark-theme so the popover reads identically wherever
             it's dropped in. --}}
        :root {
            --bn-ink: #101a2b;
            --bn-ink-soft: #45547a;
            --bn-muted: #6b7a99;
            --bn-page-bg: #f1f3fb;
            --bn-glass: rgba(255, 255, 255, .6);
            --bn-glass-strong: rgba(255, 255, 255, .75);
            --bn-glass-border: rgba(255, 255, 255, .7);
            --bn-glass-hi: rgba(255, 255, 255, .9);
            --bn-shadow: rgba(31, 34, 74, .16);
            --bn-track: rgba(16, 26, 43, .07);
        }
        .dark-theme {
            --bn-ink: #f1f3fb;
            --bn-ink-soft: #aab3d1;
            --bn-muted: #8c97bd;
            --bn-page-bg: #0b0d14;
            --bn-glass: rgba(255, 255, 255, .055);
            --bn-glass-strong: rgba(255, 255, 255, .07);
            --bn-glass-border: rgba(255, 255, 255, .12);
            --bn-glass-hi: rgba(255, 255, 255, .07);
            --bn-shadow: rgba(0, 0, 0, .55);
            --bn-track: rgba(255, 255, 255, .08);
        }
    </style>
    @endpush
@endonce

<div class="bn-theme-picker">
    <button id="bnThemeBtn" type="button" class="btn bn-theme-trigger" title="Theme colours" aria-haspopup="true" aria-expanded="false">
        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
            <circle cx="7.5" cy="7" r="4.5" fill="#0097B2" fill-opacity="0.9"/>
            <circle cx="13" cy="8" r="4.5" fill="#8B7BF0" fill-opacity="0.85"/>
            <circle cx="10" cy="13.5" r="4.5" fill="#EC4899" fill-opacity="0.8"/>
        </svg>
    </button>
    <div id="bnThemePanel" class="bn-theme-panel" hidden>
        <div class="bn-theme-head">
            <h6>Theme colours</h6>
            <p>Pick a slot, then a colour — it applies straight away and is remembered on this device.</p>
        </div>
        <div class="bn-theme-slots">
            <button type="button" class="bn-theme-slot" data-slot="p">
                <span class="bn-theme-slot-dot"></span> Primary
            </button>
            <button type="button" class="bn-theme-slot" data-slot="s">
                <span class="bn-theme-slot-dot"></span> Secondary
            </button>
            <button type="button" class="bn-theme-slot" data-slot="a">
                <span class="bn-theme-slot-dot"></span> Accent
            </button>
        </div>
        <div class="bn-theme-grid" id="bnThemeGrid"></div>
        <button type="button" class="bn-theme-noaccent" id="bnThemeNoAccent">No accent (auto)</button>
        <div class="bn-theme-presets">
            <p>Or start from a preset</p>
            <div class="bn-theme-preset-row" id="bnThemePresets"></div>
        </div>
        <div class="bn-theme-preview-card">
            <span class="bn-theme-preview-pill p">Primary</span>
            <span class="bn-theme-preview-pill s">Secondary</span>
            <div class="bn-theme-preview-bar"><span></span></div>
        </div>
        <div class="bn-theme-actions">
            <button type="button" class="bn-theme-reset" id="bnThemeReset">Use Brainova colours</button>
        </div>
    </div>
</div>
