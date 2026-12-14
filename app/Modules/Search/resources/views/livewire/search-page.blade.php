{{-- Search results (roadmap B5, D21.2 item 7): see App\Modules\Search\Livewire\SearchPage. --}}
@use('App\Modules\Catalog\Enums\TagType')

{{-- With a query, phones show the title in the compact header (layouts.app), so the list starts right under it. --}}
<div class="space-y-3 md:space-y-6">
    <header @class(['space-y-3', 'max-md:contents' => $q !== ''])>
        <h1 @class(['text-2xl font-bold text-ink-900 xl:text-3xl', 'max-md:sr-only' => $q !== ''])>
            @if ($q === '')
                جستجو
            @else
                نتایج جستجو برای «{{ $q }}»
            @endif
        </h1>

        {{-- Remember this search in the browser's recent searches (latest 6; owner, 2026-11-14). --}}
        @if ($q !== '' && $available)
            <span hidden x-data x-init="$store.searchHistory.add(@js($q))"></span>
        @endif

        {{-- No box of its own: the header's box holds the query (owner, 2026-11-15: one search bar). Opened without a
             query (the «جستجو» tab), the cursor goes straight into that box. --}}
        @if ($q === '')
            <span hidden x-data x-init="$nextTick(() => document.getElementById(window.matchMedia('(min-width: 768px)').matches ? 'site-search' : 'site-search-mobile')?.focus())"></span>
        @endif
    </header>

    {{-- A concern or an ingredient the text asks for (owner, 2026-12-14): «مناسب برای» a concern, «حاوی» an
         ingredient, never a treatment claim. --}}
    @if ($intentTag !== null)
        <a href="{{ route('tags.show', $intentTag) }}" wire:navigate class="flex min-h-14 items-center gap-3 rounded-card border border-primary-200 bg-primary-50 px-4 py-3 text-ink-900 hover:border-primary-300 focus-visible:outline-2 focus-visible:outline-primary-700">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-card text-primary-700">
                @if ($intentTag->getType() === TagType::Need)
                    <x-heroicon-s-heart class="size-5" />
                @else
                    <x-heroicon-s-beaker class="size-5" />
                @endif
            </span>
            <span class="min-w-0 flex-1">
                <span class="block font-bold">
                    {{ $intentTag->getType() === TagType::Need ? 'محصولات مناسب برای' : 'محصولات حاوی' }} «{{ $intentTag->getNameFa() }}»
                </span>
                <span class="block text-sm text-ink-500">همه محصولات این برچسب را یک‌جا ببینید</span>
            </span>
            <x-heroicon-s-chevron-left class="size-5 shrink-0 text-primary-700" />
        </a>
    @endif

    @if ($q !== '' && ! $available)
        <div role="status" class="rounded-card bg-warning-500/10 px-4 py-6 text-center text-ink-900">
            جستجو موقتاً در دسترس نیست. لطفاً چند دقیقه دیگر دوباره امتحان کنید یا از دسته‌بندی‌ها استفاده کنید.
        </div>
    @elseif ($q !== '' && $total > 0)
        @if ($searchedFor !== null)
            <p class="text-sm text-ink-500">چیزی برای «{{ $q }}» پیدا نشد؛ نتایج <span class="font-bold text-ink-900">«{{ $searchedFor }}»</span> نمایش داده می‌شود.</p>
        @endif
        <livewire:catalog::product-listing
            :query="$q"
            product-route="search.open"
            :product-route-parameters="['searchLog' => $searchLogId]"
            :key="'search-'.md5($q)"
        />
    @elseif ($q !== '')
        {{-- Like the empty cart and an empty list (owner, 2026-11-15): one clear way on. --}}
        <div class="rounded-card border border-line-200 bg-card px-6 py-12 text-center">
            <span class="clay-icon mx-auto size-16">
                <x-heroicon-s-magnifying-glass class="size-7" />
            </span>
            <p class="mt-4 font-bold text-ink-900">کالایی برای «{{ $q }}» پیدا نشد</p>
            @if ($didYouMean)
                <p class="mt-2 text-ink-900">منظورتان <a href="{{ route('search', ['q' => $didYouMean]) }}" wire:navigate class="font-bold text-primary-700 underline-offset-4 hover:underline">«{{ $didYouMean }}»</a> بود؟</p>
            @endif
            <p class="mt-1 text-sm text-ink-500">املای کلمه را بررسی کنید، از کلمه‌های کوتاه‌تر استفاده کنید یا از پیشنهادهای زیر کمک بگیرید.</p>
            <a href="{{ route('categories.index') }}" wire:navigate class="mt-5 inline-flex h-12 items-center justify-center gap-2 rounded-card bg-primary-700 px-6 font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                <x-heroicon-s-squares-2x2 class="size-5" />
                مشاهده همه دسته‌بندی‌ها
            </a>
        </div>
    @endif

    @if ($q === '' || $total === 0)
        <section aria-labelledby="search-suggestions" class="space-y-4">
            <h2 id="search-suggestions" class="text-lg font-bold text-ink-900">پیشنهاد ما</h2>
            <x-catalog::tag-chips label="جستجوهای پرطرفدار" />
            @if ($categories !== [])
                <ul class="flex flex-wrap gap-2">
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ $category->url() }}" wire:navigate class="flex h-11 items-center rounded-full border border-line-200 bg-card px-4 text-sm text-ink-900 hover:border-primary-300 hover:text-primary-700">{{ $category->nameFa }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
