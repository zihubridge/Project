{{--
    SEO head tags. Pages set:
      @section('title', '...')         page title (brand is appended unless it already contains it)
      @section('description', '...')   meta description (150-160 chars)
      @section('robots', 'noindex, follow')   optional
      @push('schema') <script type="application/ld+json">...</script> @endpush   optional page schema
--}}
@php
    $brand = 'ZihuBridge';
    $siteUrl = rtrim(config('app.url') ?: url('/'), '/');
    $rawTitle = trim($__env->yieldContent('title'));
    $seoTitle = $rawTitle === ''
        ? 'ZihuBridge: Non-Custodial Cross-Chain Crypto Swap'
        : (str_contains($rawTitle, $brand) ? $rawTitle : $rawTitle . ' | ' . $brand);
    $seoDescription = trim($__env->yieldContent('description'))
        ?: 'Swap crypto across chains with no sign-up and no custody. Exchange BTC, ETH, SOL, USDT, USDC, XRP, XLM and 100+ coins straight to your own wallet.';
    $seoRobots = trim($__env->yieldContent('robots')) ?: 'index, follow, max-image-preview:large';
    // /swap shows the same page as / so both point to the homepage.
    $canonical = request()->routeIs('home', 'swap.index') ? url('/') : url()->current();
    $ogImage = asset('assets/images/og-image.png');
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $canonical }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $brand }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="ZihuBridge cross-chain crypto swap">
<meta property="og:locale" content="en_US">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@@ZihuBridge">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">

@php
    // Kept inside @php so Blade never reads the '@' keys as directives.
    $seoSiteSchema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => $siteUrl . '/#organization',
            'name' => $brand,
            'url' => $siteUrl . '/',
            'logo' => asset('assets/images/logo.png'),
            'sameAs' => ['https://x.com/ZihuBridge', 'https://github.com/zihubridge'],
        ],
        [
            '@type' => 'WebSite',
            '@id' => $siteUrl . '/#website',
            'name' => $brand,
            'url' => $siteUrl . '/',
            'publisher' => ['@id' => $siteUrl . '/#organization'],
        ],
    ],
];
@endphp
<script type="application/ld+json">{!! json_encode($seoSiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@stack('schema')
