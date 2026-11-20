<!DOCTYPE html>
<html lang="en-GB">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Paper background before CSS loads, to avoid a white flash --}}
        <style>
            html {
                background-color: #f6f4ef;
            }
        </style>

        {{-- Temporary icons generated from the logo's "S"; replace with a proper mark. --}}
        <link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
        <link rel="icon" href="/icon-512.png" type="image/png" sizes="512x512">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        {{-- Hero image (often the LCP element): fetch before the JS bundle runs. A `media`
             query per hint matches the <picture> sources, so phones preload only small files. --}}
        @foreach ($preloadImages ?? [] as $preload)
            <link rel="preload" as="image" imagesrcset="{{ $preload['srcset'] }}" imagesizes="{{ $preload['sizes'] }}"@if ($preload['media']) media="{{ $preload['media'] }}"@endif fetchpriority="high">
        @endforeach

        {{-- Structured data in the initial HTML; </script> can't be injected (JSON_HEX_TAG). --}}
        @if (! empty($jsonLd))
            <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
        @endif

        {{-- Cookieless analytics (production only; no cookies, so no consent needed). The
             stub queues goals sent before Plausible's script has loaded. --}}
        @if (! empty($analyticsScript))
            @if (($analyticsScript['attributes']['data-domain'] ?? null) !== null)
                <script>window.plausible = window.plausible || function () { (window.plausible.q = window.plausible.q || []).push(arguments); };</script>
            @endif
            <script defer src="{{ $analyticsScript['src'] }}"@foreach ($analyticsScript['attributes'] as $attribute => $value) {{ $attribute }}="{{ $value }}"@endforeach></script>
        @endif

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        {{-- Fallback head if server rendering is unavailable; the same tags come from PageMeta.
             Tagged `inertia` so the client replaces them on navigation. --}}
        <x-inertia::head>
            @isset($seo)
                <title inertia>{{ $seo->title }}</title>
                @if ($seo->description)
                    <meta name="description" content="{{ $seo->description }}" inertia="description">
                @endif
                <link rel="canonical" href="{{ $seo->canonical }}" inertia="canonical">
                @if ($seo->noindex)
                    <meta name="robots" content="noindex" inertia="robots">
                @endif
                @php($shareImage = $seo->image ?? $siteSeo->image ?? null)
                <meta property="og:type" content="{{ $seo->type }}" inertia="og:type">
                <meta property="og:site_name" content="{{ $siteSeo->siteName }}" inertia="og:site_name">
                <meta property="og:locale" content="{{ $siteSeo->locale }}" inertia="og:locale">
                <meta property="og:url" content="{{ $seo->canonical }}" inertia="og:url">
                <meta property="og:title" content="{{ $seo->ogTitle ?: $seo->title }}" inertia="og:title">
                @if ($seo->ogDescription ?: $seo->description)
                    <meta property="og:description" content="{{ $seo->ogDescription ?: $seo->description }}" inertia="og:description">
                @endif
                @if ($shareImage)
                    <meta property="og:image" content="{{ $shareImage->url }}" inertia="og:image">
                    <meta property="og:image:width" content="{{ $shareImage->width }}" inertia="og:image:width">
                    <meta property="og:image:height" content="{{ $shareImage->height }}" inertia="og:image:height">
                    <meta property="og:image:alt" content="{{ $shareImage->alt }}" inertia="og:image:alt">
                @endif
                <meta name="twitter:card" content="{{ $shareImage ? 'summary_large_image' : 'summary' }}" inertia="twitter:card">
            @else
                <title>{{ config('app.name', 'Laravel') }}</title>
            @endisset
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
