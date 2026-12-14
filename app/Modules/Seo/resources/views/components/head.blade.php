{{--
    SEO <head> tags of every storefront page (roadmap S38): title «… | هوتانا», description, canonical address, robots,
    Open Graph and Twitter card for link previews (a large card: the page's own image, or the branded 1200×630 card),
    and the page's JSON-LD. All in the first HTML: WhatsApp, Telegram and Facebook do not run scripts. Pages pass `title`
    (->title()), and optionally `description` and `seo` (App\Modules\Seo\Data\SeoMeta) through ->layoutData().
    A page with a product list (owner, 2026-12-13) shares its first product's photo when it has no image of its own, and a
    filtered list shares its filters: their names in the preview's title and description, and its own address as og:url
    (App\Modules\Seo\Support\ListingSharePreview). Rules: App\Modules\Seo\Support\SeoDefaults.
--}}
@props(['title' => null, 'description' => null, 'seo' => null])

@use('App\Modules\Seo\Support\SeoDefaults')
@use('App\Modules\Seo\Data\ShareImage')
@use('App\Modules\Seo\Support\ListingSharePreview')
@use('App\Modules\Seo\Support\SeoText')

@php
    $siteName = (string) config('app.display_name');
    // A list's ?page=N gets its own title and description (owner, 2026-12-13): «… - صفحه ۲».
    $pageSuffix = SeoDefaults::pageSuffix(request());
    $title = filled($title) ? $title.$pageSuffix : $title;
    $fullTitle = filled($title) ? $title.' | '.$siteName : $siteName;
    $metaDescription = ($seo?->description ?? (filled($description) ? $description : SeoDefaults::DESCRIPTION)).$pageSuffix;
    $canonical = SeoDefaults::canonical(request());
    $noindex = SeoDefaults::isNoindex(request(), $seo);
    $listing = app(ListingSharePreview::class);
    $filterLabels = $listing->filterLabels();
    $shareTitle = (filled($title) ? $title : $siteName).($filterLabels === [] ? '' : ' · '.implode(' · ', $filterLabels));
    $shareDescription = $filterLabels === [] ? $metaDescription : SeoText::description('فیلتر: '.implode('، ', $filterLabels).'. '.$metaDescription);
    $shareUrl = $listing->isDescribed() ? SeoDefaults::shareUrl(request()) : $canonical;
    $image = $seo?->image ?? $listing->image() ?? ShareImage::default();
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<link rel="canonical" href="{{ $canonical }}">
<meta name="robots" content="{{ $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large' }}">

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="fa_IR">
<meta property="og:type" content="{{ $seo?->type ?? 'website' }}">
<meta property="og:title" content="{{ $shareTitle }}">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:url" content="{{ $shareUrl }}">
<meta property="og:image" content="{{ $image->url }}">
@if (str_starts_with($image->url, 'https://'))
<meta property="og:image:secure_url" content="{{ $image->url }}">
@endif
<meta property="og:image:type" content="{{ $image->type }}">
<meta property="og:image:width" content="{{ $image->width }}">
<meta property="og:image:height" content="{{ $image->height }}">
<meta property="og:image:alt" content="{{ $image->alt }}">
@foreach ($seo?->openGraph ?? [] as $property => $content)
<meta property="{{ $property }}" content="{{ $content }}">
@endforeach
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $shareTitle }}">
<meta name="twitter:description" content="{{ $shareDescription }}">
<meta name="twitter:image" content="{{ $image->url }}">
<meta name="twitter:image:alt" content="{{ $image->alt }}">

@foreach ($seo?->structuredData ?? [] as $block)
    <script type="application/ld+json">{!! json_encode($block, $jsonFlags) !!}</script>
@endforeach
