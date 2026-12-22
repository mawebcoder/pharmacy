<?php

use App\Modules\Catalog\Data\CategoryNode;
use App\Modules\Catalog\Queries\CategoryTree;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * All categories (roadmap B9.1): the page behind the mobile "دسته‌ها" tab. Only the top level, as a grid of text cards
 * (owner, 2026-12-03: categories show no images); a category's page shows its subcategories as chips. Only the
 * categories with a product for sale, like the menus (owner, 2026-12-22). Tablet and desktop also reach the categories
 * through the header bar and mega-menu.
 */
new #[Title('دسته‌بندی‌ها')] class extends Component
{
    /**
     * @return list<CategoryNode>
     */
    #[Computed]
    public function roots(): array
    {
        return app(CategoryTree::class)->menuRoots();
    }

    /** Its own meta description, not the site default shared with other pages (Google: one per page). */
    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view()->layoutData(['description' => 'همه دسته‌بندی‌ها و زیردسته‌های هوتانا در یک صفحه؛ دسته مورد نظرتان را پیدا کنید، محصولاتش را مقایسه کنید و آنلاین سفارش دهید.']);
    }
};
?>

<div class="space-y-4">
    <x-content::banners place="categories_list" :priority="true" />

    <h1 class="text-2xl font-bold text-ink-900">دسته‌بندی‌ها</h1>

    @if ($this->roots === [])
        <div class="rounded-card border border-line-200 bg-card px-6 py-12 text-center text-ink-500">
            هنوز دسته‌ای ثبت نشده است.
        </div>
    @else
        <ul class="grid grid-cols-2 gap-2 md:grid-cols-3 md:gap-3 xl:grid-cols-4">
            @foreach ($this->roots as $root)
                <li wire:key="category-{{ $root->id }}">
                    <x-catalog::category-card :href="$root->url()" :name="$root->nameFa" />
                </li>
            @endforeach
        </ul>
    @endif
</div>
