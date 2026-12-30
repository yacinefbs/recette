@php
$social = empty($seo['image']) ? \App\Support\SocialImage::forUrl($seo['canonical'] ?? null) : null;
$ogImage = $seo['image'] ?? ($social['url'] ?? asset('assets/images/hero-img7.png'));
$adProviderSettings = app(\App\Services\AdProviderSettings::class);
$homeMaintenancePrivate = request()->is('home-maintenance/dashboard', 'home-maintenance/properties/*', 'home-maintenance/tasks/*');
@endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Montserrat:400,500,600,700%7CRoboto:400,500,700&amp;display=swap">
@unless (in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]'], true))
    @include('partials.analytics')
    @if (!$homeMaintenancePrivate && $adProviderSettings->enabled('google_adsense'))
        <link rel="preconnect" href="https://pagead2.googlesyndication.com" crossorigin>
        @include('partials.adsense')
    @endif
    @if (!$homeMaintenancePrivate && $adProviderSettings->enabled('adsterra'))
        <link rel="stylesheet" href="{{ asset('assets/css/adsterra.css') }}">
        <script>window.ttAdsterraConfig = {!! json_encode(config('services.adsterra'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};</script>
        <script defer src="{{ asset('assets/js/adsterra.js') }}"></script>
    @endif
@endunless
@if (config('app.google_site_verification'))
    <meta name="google-site-verification" content="{{ config('app.google_site_verification') }}">
@endif
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="robots" content="{{ $seo['robots'] ?? 'index,follow,max-image-preview:large,max-snippet:-1' }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:locale" content="en_US">
    <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    @if ($social || !empty($seo['image_width']))
    <meta property="og:image:width" content="{{ $seo['image_width'] ?? 1200 }}">
    <meta property="og:image:height" content="{{ $seo['image_height'] ?? 630 }}">
    <meta property="og:image:type" content="{{ $seo['image_type'] ?? 'image/jpeg' }}">
    @endif
    <meta property="og:image:alt" content="{{ $seo['title'] }}">
    @if (config('services.social.facebook_app_id'))
    <meta property="fb:app_id" content="{{ config('services.social.facebook_app_id') }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:domain" content="{{ parse_url(config('app.url'), PHP_URL_HOST) }}">
    <meta name="twitter:url" content="{{ $seo['canonical'] }}">
    @if (config('services.social.twitter'))
    <meta name="twitter:site" content="{{ config('services.social.twitter') }}">
    <meta name="twitter:creator" content="{{ config('services.social.twitter') }}">
    @endif
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $seo['title'] }}">
    <meta name="pinterest-rich-pin" content="true">
    <meta name="theme-color" content="#ffffff">
    <meta name="application-name" content="{{ config('app.name') }}">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <meta itemprop="name" content="{{ $seo['title'] }}">
    <meta itemprop="description" content="{{ $seo['description'] }}">
    <meta itemprop="image" content="{{ $ogImage }}">
    <link rel="alternate" type="text/plain" href="{{ url('/llms.txt') }}" title="LLMs.txt">
    <script type="application/ld+json">{!! \App\Support\SiteSchema::json() !!}</script>
    @foreach ($seo['schema'] ?? [] as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    <script>
    if (navigator.modelContext && navigator.modelContext.registerTool) {
        navigator.modelContext.registerTool({
            name: 'search_recipes',
            description: 'Search topictrail.me recipes by name or ingredient keyword and open the results page.',
            inputSchema: {type: 'object', properties: {query: {type: 'string', description: 'Recipe name or keyword, e.g. chicken'}}, required: ['query']},
            execute: async function (args) {
                var q = String((args && args.query) || '').trim().slice(0, 100);
                var url = '{{ route('recipes.index') }}?q=' + encodeURIComponent(q);
                window.location.assign(url);
                return {content: [{type: 'text', text: 'Opening recipe search results: ' + url}]};
            }
        });
    }
    </script>
