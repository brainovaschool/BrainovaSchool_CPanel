<!-- HOME: welcome band -->
<section class="bn-welcome">
    <div class="container">
        <p class="bn-eyebrow">Beyond classrooms</p>

        <div class="bn-welcome-strip">
            <span class="bn-welcome-strip__bar" aria-hidden="true"></span>
            <p class="bn-welcome-strip__text">
                Where curiosity sparks intelligence &mdash; and intelligence drives innovation.
            </p>
        </div>

        <p class="bn-welcome-sub">
            Brainova is an online school built around your child &mdash; a learner-centric, future-ready
            curriculum with personalised, AI-enabled teaching, small live groups and weekly progress
            shared straight to your parent account.
        </p>
        <div class="bn-welcome-cta">
            {{-- Free assessment is the primary CTA (T3); admissions and the
                 program catalogue stay available as secondary options. --}}
            <a href="{{ route('frontend.register-assessment') }}" class="bn-btn bn-btn--primary">Take the free assessment</a>
            <a href="{{ route('frontend.contact') }}" class="bn-btn bn-btn--ghost">Talk to admissions</a>
            <a href="{{ route('frontend.courses') }}" class="bn-btn bn-btn--ghost">Explore all programs</a>
        </div>
    </div>
</section>
