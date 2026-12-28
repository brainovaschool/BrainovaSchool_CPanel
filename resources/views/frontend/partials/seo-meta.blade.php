{{-- Title, description, canonical, sharing tags and school data for every public
     page. A page can set these sections: title or title_full, meta_description,
     canonical. The school data repeats only what the site already shows (footer
     text, contact email and phone, social links from Website Setup). --}}
@php
    $seoTitle = \App\Support\Seo::clean($__env->yieldContent('title_full'));
    if ($seoTitle === '') {
        $seoTitle = \App\Support\Seo::clean($__env->yieldContent('title', 'Home')) . ' | Brainova School | Beyond Classrooms';
    }

    $seoDescription = \App\Support\Seo::clean($__env->yieldContent('meta_description'))
        ?: \App\Support\Seo::clean(setting('application_name'));

    // Query strings are dropped (filters, tracking codes, link signatures)
    // except the two that show genuinely different content.
    $seoCanonical = \App\Support\Seo::clean($__env->yieldContent('canonical')) ?: url()->current();
    $seoQuery = [];
    if (request()->routeIs('frontend.news') && request()->query('type') === 'blog') {
        $seoQuery['type'] = 'blog';
    }
    $seoPage = request()->query('page');
    if (is_string($seoPage) && ctype_digit($seoPage) && (int) $seoPage > 1) {
        $seoQuery['page'] = (int) $seoPage;
        $seoTitle .= ' | Page ' . (int) $seoPage;
    }
    if ($seoQuery) {
        $seoCanonical .= '?' . http_build_query($seoQuery);
    }

    $seoLogo = globalAsset(setting('dark_logo'), 'dark.png');

    $seoSocial = [];
    foreach ($sections['social_links']->data ?? [] as $seoItem) {
        $seoLink = trim((string) ($seoItem['link'] ?? ''));
        // Skip empty and placeholder links such as http://www.facebook.com
        if (preg_match('#^https?://[^/]+/.+#i', $seoLink)) {
            $seoSocial[] = $seoLink;
        }
    }

    $seoSchool = array_filter([
        '@context'      => 'https://schema.org',
        '@type'         => 'EducationalOrganization',
        '@id'           => url('/') . '#organization',
        'name'          => 'Brainova School',
        'alternateName' => 'Brainova',
        'slogan'        => 'Beyond Classrooms',
        'url'           => url('/'),
        'logo'          => $seoLogo,
        'description'   => 'Brainova is an online school from Pre-K to A Levels: Pakistani (Matric, Intermediate), Cambridge (O/A Levels) and Pearson Edexcel.',
        'email'         => trim((string) setting('email')),
        'telephone'     => trim((string) settingLocale('phone')),
        'sameAs'        => array_values(array_unique($seoSocial)),
    ]);
@endphp
<title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Brainova School">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoLogo }}">
    <meta property="og:image:alt" content="Brainova School logo">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoLogo }}">
    <script type="application/ld+json">{!! json_encode($seoSchool, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
