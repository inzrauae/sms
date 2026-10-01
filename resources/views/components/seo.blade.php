@props([
    'title',
    'description',
    'canonical' => null,
    'robots' => null,
    'type' => 'website',
    'image' => null,
    'og' => true,
    'keywords' => null,
    'region' => null,
    'siteName' => null,
])
@php
    $canonical = $canonical ?? url()->current();
    // The extra directives permit full snippets and large image previews,
    // which is what search and answer engines quote from.
    $robots = $robots ?? 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1';
    $ogImage = $image ?? asset('images/og-cover.png');
    $places = ['LK' => 'Sri Lanka'];
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@if ($keywords)
<meta name="keywords" content="{{ $keywords }}">
@endif
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">
@if ($region && isset($places[$region]))
<meta name="geo.region" content="{{ $region }}">
<meta name="geo.placename" content="{{ $places[$region] }}">
@endif
@if ($og)
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $siteName ?? config('portal.brand_name') }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
@if (! $image)
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Bulk SMS for Sri Lanka: Dialog, Mobitel, Hutch and Airtel">
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
