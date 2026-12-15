<?php

use App\Modules\Content\Models\Page;
use App\Modules\Content\Queries\Guides;
use App\Modules\Content\Support\ArticleBody;
use App\Modules\Content\Support\PageContent;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Seo\Support\SeoText;
use App\Modules\Seo\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * «راهنماها» (/guides; owner, 2026-12-15): the published buying and comparison guides, newest first, each with a short
 * summary (its SEO description, else the start of its text), its update date and its hub. Carries CollectionPage and
 * breadcrumb structured data; kept out of search results while there is no guide.
 */
new class extends Component
{
    public function render(Guides $guides): View
    {
        $items = $guides->active()->map(fn (Page $page): array => [
            'page' => $page,
            'summary' => SeoText::description($page->getSeoDescription(), ArticleBody::strip(PageContent::toHtml($page))),
            'hub' => $page->hubLink(),
        ]);

        return $this->view(['items' => $items])
            ->title('راهنماهای خرید')
            ->layoutData(['seo' => new SeoMeta(
                description: 'راهنماهای خرید هوتانا برای انتخاب و مقایسه محصولات مراقبت پوست و مو، آرایشی، بهداشتی و مکمل‌ها بر اساس نیاز شما.',
                noindex: $items->isEmpty(),
                structuredData: [
                    StructuredData::collectionPage('راهنماهای خرید', route('guides.index'), $items->map(fn (array $item): array => [
                        'name' => $item['page']->getTitle(),
                        'url' => $item['page']->url(),
                    ])->values()->all()),
                    StructuredData::breadcrumbs([
                        ['name' => (string) config('app.display_name'), 'url' => route('home')],
                        ['name' => 'راهنماها', 'url' => route('guides.index')],
                    ]),
                ],
            )]);
    }
};
?>

<div class="mx-auto max-w-3xl">
    <nav aria-label="مسیر صفحه" class="mb-4 text-sm text-ink-500">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700 hover:underline">خانه</a></li>
            <li aria-hidden="true"><x-heroicon-s-chevron-left class="size-3" /></li>
            <li aria-current="page" class="text-ink-900">راهنماها</li>
        </ol>
    </nav>

    <h1 class="text-2xl font-bold text-ink-900 xl:text-3xl">راهنماهای خرید</h1>
    <p class="mt-2 text-ink-500">برای انتخاب محصول مناسب پوست، مو و نیاز خود، این راهنماها را بخوانید.</p>

    @forelse ($items as $item)
        @if ($loop->first)<ul class="mt-6 space-y-3">@endif
        <li wire:key="guide-{{ $item['page']->getId() }}">
            <article class="relative rounded-card border border-line-200 bg-card p-4 transition-colors hover:border-primary-700 md:p-6">
                <h2 class="text-lg font-bold text-ink-900">
                    <a href="{{ $item['page']->url() }}" wire:navigate.hover class="after:absolute after:inset-0 focus-visible:outline-2 focus-visible:outline-primary-700">{{ $item['page']->getTitle() }}</a>
                </h2>
                @if ($item['summary'])
                    <p class="mt-2 line-clamp-3 text-sm leading-7 text-ink-500">{{ $item['summary'] }}</p>
                @endif
                <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-500">
                    @if ($item['page']->getUpdatedAt())
                        <span>به‌روزرسانی: <time datetime="{{ $item['page']->getUpdatedAt()->toAtomString() }}">@jalali($item['page']->getUpdatedAt())</time></span>
                    @endif
                    @if ($item['hub'])
                        <span aria-hidden="true">·</span>
                        <span>{{ $item['hub']['name'] }}</span>
                    @endif
                </p>
            </article>
        </li>
        @if ($loop->last)</ul>@endif
    @empty
        <p class="mt-6 rounded-card border border-line-200 bg-card p-6 text-center text-ink-500">راهنمایی هنوز منتشر نشده است.</p>
    @endforelse
</div>
