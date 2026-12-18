<!-- Website fix list v2, T19: the same "start with the free assessment"
     block on the home page (below the hero) and on /courses (above the
     program list). Names no fee, date or course so it never goes stale on
     its own. Reuses the handbook-CTA band styling - no new CSS needed. -->
<section class="bn-home-section bn-handbook">
    <div class="container">
        <div class="bn-handbook-inner bn-aurora">
            <div>
                <p class="bn-eyebrow">Not sure where to begin?</p>
                <h2>Start with the free assessment</h2>
                <p>After the assessment we recommend online tuition support for the topics your child needs: English, Urdu, Science, Maths and more, from Pre-K to Matric, Intermediate, O Levels and A Levels. Fees vary for each child, so talk to admissions. New short courses launch this winter.</p>
                <p style="font-size:.85rem;opacity:.75;margin-top:8px;">Pakistani: Matric / SSC, Intermediate / HSSC &middot; Cambridge: O Levels / IGCSE, A Levels &middot; Pearson Edexcel: International GCSE, International A Levels</p>
            </div>
            <div class="bn-handbook-actions">
                <a href="{{ route('frontend.register-assessment') }}" class="bn-btn bn-btn--primary">Take the free assessment</a>
                <a href="{{ route('frontend.contact') }}" class="bn-btn bn-btn--ghost">Talk to admissions</a>
            </div>
        </div>
    </div>
</section>
