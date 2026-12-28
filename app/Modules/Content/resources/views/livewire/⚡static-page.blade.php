<?php

use App\Modules\Catalog\Queries\FeaturedProducts;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Support\ArticleBody;
use App\Modules\Content\Support\PageContent;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Seo\Support\SeoText;
use App\Modules\Seo\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * A static page (roadmap B5 /pages/{slug}, S29): breadcrumb, title and the body, cleaned again before it is shown
 * (PageContent). Inactive, deleted or unknown pages are 404. Without an SEO description, the meta description comes
 * from the body, so no two pages share the site's default one; the page carries breadcrumb structured data.
 * An article (owner, 2026-12-15) goes through «مجلهٔ سلامت» in its trail, shows its publish and update dates, its
 * reading time and its reviewer under the title, its featured products for sale as cards (where the text says [[products]], else after it)
 * and a link to its hub, and carries Article structured data. With two or more H2 sections it opens with a «فهرست مطالب»
 * linking to each H2 and H3 (owner, 2026-12-28; ArticleBody::withContents).
 */
new class extends Component
{
    /** An article shows its «فهرست مطالب» from this many H2 sections. */
    private const int MIN_CONTENTS_SECTIONS = 2;

    public Page $page;

    public function mount(string $slug): void
    {
        $this->page = Page::query()->active()->where(Page::COLUMN_SLUG, mb_strtolower($slug))->firstOrFail();
    }

    public function render(): View
    {
        $html = PageContent::toHtml($this->page);
        $text = ArticleBody::strip($html);
        $isArticle = $this->page->isArticle();
        [$html, $contents] = $isArticle ? ArticleBody::withContents($html) : [$html, []];
        $contents = collect($contents)->where('level', 2)->count() >= self::MIN_CONTENTS_SECTIONS ? $contents : [];
        [$before, $after] = $isArticle ? ArticleBody::split($html) : [$text, null];
        $products = $isArticle ? app(FeaturedProducts::class)->sellable($this->page->getProductIds()) : collect();
        $hub = $isArticle ? $this->page->hubLink() : null;
        $description = SeoText::description($this->page->getSeoDescription(), $text, $this->page->getTitle().' در هوتانا.');
        $trail = array_values(array_filter([
            ['name' => (string) config('app.display_name'), 'url' => route('home')],
            $isArticle ? ['name' => 'مجلهٔ سلامت', 'url' => route('guides.index')] : null,
            ['name' => $this->page->getTitle(), 'url' => $this->page->url()],
        ]));

        return $this->view([
            'before' => $before,
            'after' => $after,
            'isArticle' => $isArticle,
            'contents' => $contents,
            'products' => $products,
            'hub' => $hub,
        ])
            ->title($this->page->getSeoTitle() ?? $this->page->getTitle())
            ->layoutData(['seo' => new SeoMeta(
                description: $description,
                structuredData: array_values(array_filter([
                    $isArticle ? StructuredData::article([
                        'headline' => $this->page->getTitle(),
                        'description' => $description,
                        'url' => $this->page->url(),
                        'published' => $this->page->getPublishedAt(),
                        'modified' => $this->page->getUpdatedAt(),
                        'reviewer' => $this->page->getReviewer(),
                        'minutes' => $this->page->readingMinutes(),
                        'image' => StructuredData::absolute(ArticleBody::firstImage($html)),
                    ]) : null,
                    StructuredData::breadcrumbs($trail),
                ])),
            )]);
    }
};
?>

<article class="mx-auto max-w-3xl">
    <nav aria-label="مسیر صفحه" class="mb-4 text-sm text-ink-500">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700 hover:underline">خانه</a></li>
            <li aria-hidden="true"><x-heroicon-s-chevron-left class="size-3" /></li>
            @if ($isArticle)
                <li><a href="{{ route('guides.index') }}" wire:navigate class="hover:text-primary-700 hover:underline">مجلهٔ سلامت</a></li>
                <li aria-hidden="true"><x-heroicon-s-chevron-left class="size-3" /></li>
            @endif
            <li aria-current="page" class="text-ink-900">{{ $page->getTitle() }}</li>
        </ol>
    </nav>

    <div class="rounded-card border border-line-200 bg-card px-4 py-6 md:px-8 md:py-8">
        <h1 class="text-2xl font-bold text-ink-900 xl:text-3xl">{{ $page->getTitle() }}</h1>

        @if ($isArticle)
            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-500">
                @if ($page->getPublishedAt())
                    <span>انتشار: <time datetime="{{ $page->getPublishedAt()->toAtomString() }}">@jalali($page->getPublishedAt())</time></span>
                @endif
                @if ($page->getUpdatedAt())
                    @if ($page->getPublishedAt())<span aria-hidden="true">·</span>@endif
                    <span>به‌روزرسانی: <time datetime="{{ $page->getUpdatedAt()->toAtomString() }}">@jalali($page->getUpdatedAt())</time></span>
                @endif
                @if ($page->getPublishedAt() || $page->getUpdatedAt())<span aria-hidden="true">·</span>@endif
                <span>زمان مطالعه: {{ \App\Modules\Shared\Support\PersianDigits::toPersian($page->readingMinutes()) }} دقیقه</span>
            </p>
            @if ($page->getReviewer())
                <p class="mt-1 flex items-center gap-1.5 text-sm text-ink-900">
                    <x-heroicon-s-check-badge class="size-4 shrink-0 text-primary-700" />
                    بازبینی‌شده توسط {{ $page->getReviewer() }}
                </p>
            @endif
        @endif

        @if ($contents !== [])
            <nav aria-labelledby="article-contents-title" class="mt-6 rounded-card border border-line-200 bg-surface-50 px-4 py-4 md:px-6">
                <p id="article-contents-title" class="text-base font-bold text-ink-900">فهرست مطالب</p>
                <ol class="mt-3 space-y-1.5 text-sm leading-7">
                    @foreach ($contents as $entry)
                        <li @class(['ps-4' => $entry['level'] === 3])>
                            <a href="#{{ $entry['id'] }}" class="text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700">{{ $entry['text'] }}</a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        @if ($before !== '' || $after !== null)
            @if ($before !== '')
                <div class="page-content mt-6">{!! $before !!}</div>
            @endif
            @if ($after !== null)
                @include('content::partials.article-products')
                @if ($after !== '')
                    <div class="page-content mt-6">{!! $after !!}</div>
                @endif
            @endif
        @else
            <p class="mt-6 text-ink-500">محتوای این صفحه به‌زودی تکمیل می‌شود.</p>
        @endif

        @if ($isArticle && $after === null)
            @include('content::partials.article-products')
        @endif

        @if ($hub !== null)
            <p class="mt-8 border-t border-line-200 pt-4">
                <a href="{{ $hub['url'] }}" wire:navigate.hover class="inline-flex min-h-11 items-center gap-1 text-sm font-bold text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700">
                    خرید {{ $hub['name'] }} در هوتانا
                    <x-heroicon-s-chevron-left class="size-4" />
                </a>
            </p>
        @endif
    </div>
</article>
