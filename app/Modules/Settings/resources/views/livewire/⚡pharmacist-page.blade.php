<?php

use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Seo\Support\StructuredData;
use App\Modules\Settings\Models\Pharmacist;
use App\Modules\Settings\Queries\Pharmacists;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * «داروساز مسئول» (roadmap B5 /pharmacist, S30): the pharmacist in charge first, with photo, council number and bio,
 * then the store's other pharmacists. Each is a Person in the page's AboutPage structured data (with breadcrumbs), so
 * search engines see who stands behind the health products (E-E-A-T).
 */
new class extends Component
{
    public function render(Pharmacists $pharmacists): View
    {
        $all = $pharmacists->all();

        return $this->view(['pharmacists' => $all])
            ->title('داروساز مسئول')
            ->layoutData(['seo' => new SeoMeta(
                description: 'آشنایی با داروساز مسئول و داروسازان هوتانا، با شماره نظام پزشکی؛ همه سفارش‌ها زیر نظر داروساز مسئول آماده و ارسال می‌شوند.',
                structuredData: array_values(array_filter([
                    $all->isEmpty() ? null : StructuredData::pharmacists($all->map(fn (Pharmacist $pharmacist): array => [
                        'name' => $pharmacist->getFullName(),
                        'responsible' => $pharmacist->isResponsible(),
                        'license' => $pharmacist->getLicenseNumber(),
                        'bio' => $pharmacist->getBio(),
                    ])->values()->all(), route('pharmacist')),
                    StructuredData::breadcrumbs([
                        ['name' => (string) config('app.display_name'), 'url' => route('home')],
                        ['name' => 'داروساز مسئول', 'url' => route('pharmacist')],
                    ]),
                ])),
            )]);
    }
};
?>

@use('App\Modules\Shared\Support\PersianDigits')

<div class="mx-auto max-w-3xl">
    <nav aria-label="مسیر صفحه" class="mb-4 text-sm text-ink-500">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700 hover:underline">خانه</a></li>
            <li aria-hidden="true"><x-heroicon-s-chevron-left class="size-3" /></li>
            <li aria-current="page" class="text-ink-900">داروساز مسئول</li>
        </ol>
    </nav>

    <h1 class="text-2xl font-bold text-ink-900 xl:text-3xl">داروساز مسئول</h1>
    <p class="mt-2 text-sm text-ink-500">همه سفارش‌ها زیر نظر داروساز مسئول آماده و ارسال می‌شوند.</p>

    @forelse ($pharmacists as $pharmacist)
        <article wire:key="pharmacist-{{ $pharmacist->getId() }}" class="mt-6 flex flex-col gap-4 rounded-card border border-line-200 bg-card p-4 md:flex-row md:items-start md:gap-6 md:p-6">
            <div class="size-32 shrink-0 overflow-hidden rounded-full bg-surface-50 md:size-40">
                @if ($pharmacist->getPhoto() !== null)
                    <x-media::picture :media="$pharmacist->getPhoto()" slot-name="pharmacist-photo" :alt="$pharmacist->getFullName()" class="size-full object-cover" />
                @else
                    <x-heroicon-s-user-circle class="size-full text-line-300" />
                @endif
            </div>
            <div class="space-y-2">
                @if ($pharmacist->isResponsible())
                    <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-3 py-1 text-xs font-bold text-primary-700">
                        <x-heroicon-s-shield-check class="size-4" />
                        داروساز مسئول
                    </span>
                @endif
                <h2 class="text-lg font-bold text-ink-900">{{ $pharmacist->getFullName() }}</h2>
                <p class="text-sm text-ink-500">شماره نظام پزشکی: <span dir="ltr">{{ PersianDigits::toPersian($pharmacist->getLicenseNumber()) }}</span></p>
                @if ($pharmacist->getBio() !== null)
                    <p class="whitespace-pre-line text-sm leading-7 text-ink-900">{{ $pharmacist->getBio() }}</p>
                @endif
            </div>
        </article>
    @empty
        <p class="mt-6 rounded-card border border-line-200 bg-card p-6 text-center text-ink-500">معرفی داروساز مسئول به‌زودی اینجا قرار می‌گیرد.</p>
    @endforelse
</div>
