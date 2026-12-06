<?php

use App\Modules\Content\Models\Page;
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
 */
new class extends Component
{
    public Page $page;

    public function mount(string $slug): void
    {
        $this->page = Page::query()->active()->where(Page::COLUMN_SLUG, mb_strtolower($slug))->firstOrFail();
    }

    public function render(): View
    {
        $html = PageContent::toHtml($this->page);

        return $this->view(['html' => $html])
            ->title($this->page->getSeoTitle() ?? $this->page->getTitle())
            ->layoutData(['seo' => new SeoMeta(
                description: SeoText::description($this->page->getSeoDescription(), $html, $this->page->getTitle().' در هوتانا.'),
                structuredData: [StructuredData::breadcrumbs([
                    ['name' => (string) config('app.display_name'), 'url' => route('home')],
                    ['name' => $this->page->getTitle(), 'url' => $this->page->url()],
                ])],
            )]);
    }
};
?>

<article class="mx-auto max-w-3xl">
    <nav aria-label="مسیر صفحه" class="mb-4 text-sm text-ink-500">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700 hover:underline">خانه</a></li>
            <li aria-hidden="true"><x-heroicon-s-chevron-left class="size-3" /></li>
            <li aria-current="page" class="text-ink-900">{{ $page->getTitle() }}</li>
        </ol>
    </nav>

    <div class="rounded-card border border-line-200 bg-card px-4 py-6 md:px-8 md:py-8">
        <h1 class="text-2xl font-bold text-ink-900 xl:text-3xl">{{ $page->getTitle() }}</h1>

        @if ($html !== '')
            <div class="page-content mt-6">{!! $html !!}</div>
        @else
            <p class="mt-6 text-ink-500">محتوای این صفحه به‌زودی تکمیل می‌شود.</p>
        @endif
    </div>
</article>
