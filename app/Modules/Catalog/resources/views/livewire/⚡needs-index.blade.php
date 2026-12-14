<?php

use App\Modules\Catalog\Queries\NeedMenu;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Seo\Support\StructuredData;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * «خرید بر اساس نیاز» (owner, 2026-12-14): the need tags of the menus (NeedMenu) under their groups, each with how many
 * of its products are for sale, linking to its tag page. The header and mobile menus link here once, never to each tag.
 * With no tag to list it stays out of search results.
 */
new #[Title('خرید بر اساس نیاز')] class extends Component
{
    public function render(): \Illuminate\Contracts\View\View
    {
        $groups = app(NeedMenu::class)->groups();

        return $this->view(['groups' => $groups])
            ->layoutData(['seo' => new SeoMeta(
                description: 'خرید محصولات آرایشی و بهداشتی بر اساس نیاز پوست و مو: لک، آکنه، چین و چروک، پوست چرب، خشک و حساس، ریزش مو و موی آسیب‌دیده در هوتانا.',
                noindex: $groups === [],
                structuredData: [StructuredData::breadcrumbs([
                    ['name' => (string) config('app.display_name'), 'url' => route('home')],
                    ['name' => 'خرید بر اساس نیاز', 'url' => route('needs.index')],
                ])],
            )]);
    }
};
?>

@use('App\Modules\Shared\Support\PersianDigits')

<div class="space-y-6">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500 max-md:hidden">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="text-ink-900">خرید بر اساس نیاز</li>
        </ol>
    </nav>

    <header class="space-y-2">
        <h1 class="text-2xl font-bold text-ink-900 xl:text-3xl">خرید بر اساس نیاز</h1>
        <p class="max-w-3xl text-sm leading-7 text-ink-500">نیاز پوست یا موی خود را انتخاب کنید تا محصولاتی را ببینید که برای همان نیاز ساخته شده‌اند.</p>
    </header>

    @if ($groups === [])
        <div class="rounded-card border border-line-200 bg-card px-6 py-12 text-center text-ink-500">
            هنوز نیازی برای نمایش ثبت نشده است.
        </div>
    @else
        @foreach ($groups as $group)
            <section wire:key="need-group-{{ $loop->index }}" class="space-y-3" aria-labelledby="need-group-{{ $loop->index }}">
                <h2 id="need-group-{{ $loop->index }}" class="text-lg font-bold text-ink-900">{{ $group['label'] }}</h2>
                <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($group['links'] as $link)
                        <li>
                            <a href="{{ $link['url'] }}" wire:navigate.hover class="flex min-h-16 items-center gap-3 rounded-card border border-line-200 bg-card px-4 py-3 hover:border-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold text-ink-900">{{ $link['name'] }}</span>
                                    <span class="block text-xs text-ink-500">{{ PersianDigits::toPersian($link['count']) }} محصول</span>
                                </span>
                                <x-heroicon-s-chevron-left class="size-5 text-ink-500" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    @endif
</div>
