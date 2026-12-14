<!-- HOME: how it works -->
<section class="bn-home-section bn-steps">
    <div class="container">
        <div class="bn-home-head">
            <p class="bn-eyebrow">Getting started</p>
            <h2>Three steps to your child&rsquo;s first day</h2>
        </div>

        <div class="bn-steps-grid">
            <div class="bn-step">
                <span class="bn-step__num">1</span>
                <h3>Tell us about your child</h3>
                <p>Share their grade and what you&rsquo;re looking for. Our admissions team suggests a starting point &mdash; a short diagnostic or straight enrollment.</p>
                <a href="{{ route('frontend.contact') }}" class="bn-step__link">Contact admissions &rarr;</a>
            </div>
            <div class="bn-step">
                <span class="bn-step__num">2</span>
                <h3>Try a free trial week</h3>
                <p>Pick a date and time. Your child joins real sessions; you get a written summary of how the week went at the end.</p>
                @if (setting('free_trial_page_mode') !== 'off')
                <a href="{{ route('frontend.book-free-trial') }}" class="bn-step__link">Book a free trial &rarr;</a>
                @else
                <a href="{{ route('frontend.contact') }}" class="bn-step__link">Contact admissions &rarr;</a>
                @endif
            </div>
            <div class="bn-step">
                <span class="bn-step__num">3</span>
                <h3>Enroll and begin</h3>
                <p>Complete online admission. Your child is set up on the learning portal with weekly progress shared to your parent account.</p>
                <a href="{{ route('frontend.online-admission') }}" class="bn-step__link">Start online admission &rarr;</a>
            </div>
        </div>
    </div>
</section>
