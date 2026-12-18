<!-- HOME: Parents Corner, hosted by guides Professor Khan & Nova. Videos
     come from the "Study Tips" / "Parenting" / "Smart Learning Solutions"
     Watch & Learn tabs, articles from the matching Knowledge Hub pages -
     same admin-managed content (Website Setup), folded into the homepage. -->
@php
    $bnKhan = public_path('frontend/img/guides/khan.png');
    $bnNova = public_path('frontend/img/guides/nova.png');
    $bnHasGuides = is_file($bnKhan) && is_file($bnNova);
@endphp

@if ($bnHasGuides)
<section class="bn-home-section bn-mascots bn-parents-corner" id="parents-corner">
    <div class="container">
        <div class="bn-home-head">
            <p class="bn-eyebrow">Parents Corner</p>
            <h2>Supporting Every Step Forward</h2>
            <p>Two guides for the grown-ups &mdash; study tips, parenting guidance and smart learning
            solutions to support your child outside the classroom too.</p>
        </div>

        <div class="bn-mascots-grid">
            <article class="bn-mascot bn-mascot--khan">
                <div class="bn-mascot__art">
                    <img src="{{ global_asset('frontend') }}/img/guides/khan.png" alt="Professor Khan, Brainova's Parents Corner guide" loading="lazy">
                </div>
                <div class="bn-mascot__body">
                    <h3>Professor Khan</h3>
                    <p>The wise, warm professor who breaks down the learning science into plain,
                    practical advice &mdash; the person parents turn to for study tips that actually work.</p>
                </div>
            </article>

            <article class="bn-mascot bn-mascot--nova">
                <div class="bn-mascot__art">
                    <img src="{{ global_asset('frontend') }}/img/guides/nova.png" alt="Nova, Brainova's Parents Corner guide" loading="lazy">
                </div>
                <div class="bn-mascot__body">
                    <h3>Nova</h3>
                    <p>The thoughtful, encouraging guide for the parenting side of things &mdash;
                    gentle reminders, real talk and smart ways to support learning at home.</p>
                </div>
            </article>
        </div>

        @if (($data['pcVideos'] ?? collect())->isNotEmpty())
            <div class="bn-mascots-videos">
                @include('frontend.partials.watch-learn-carousel', ['videos' => $data['pcVideos'], 'orientation' => 'landscape'])
            </div>
        @endif

        @if (($data['pcTopics'] ?? collect())->isNotEmpty())
            <div class="row">
                @foreach ($data['pcTopics'] as $topic)
                    <div class="col-md-6 col-lg-4 mb_30">
                        <a href="{{ route('frontend.knowledge-hub-page', $topic->pageSlug) }}" class="bn-pc-card">
                            <h4>{{ $topic->title }}</h4>
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($topic->explanation), 110) }}</p>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
