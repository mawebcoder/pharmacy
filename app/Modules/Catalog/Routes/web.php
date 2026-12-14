<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\ShortProductLinkController;
use Illuminate\Support\Facades\Route;

// Brand page (roadmap B5). Full words in addresses (decided 2026-11-07 in S14): /brands, /categories, /products.
// The brand list page is gone (owner, 2026-11-30): brands are in the menus, each linking to the product list.
Route::permanentRedirect('/brands', '/products');
Route::livewire('/brands/{slug}', 'catalog::brand-page')->name('brands.show');

// Category list for the mobile "دسته‌ها" tab (roadmap B9.1) and the category page (B5, PLP shell until S12).
Route::livewire('/categories', 'catalog::category-index')->name('categories.index');
Route::livewire('/categories/{slug}', 'catalog::category-page')->name('category.show');
// A subcategory under its category (owner, 2026-11-15), e.g. /categories/supplements/vitamins.
Route::livewire('/categories/{slug}/{subcategorySlug}', 'catalog::category-page')->name('subcategory.show');

// Tag page: nutrient / need chips link here (roadmap B5); the product list comes in S12.
Route::livewire('/t/{slug}', 'catalog::tag-page')->name('tags.show');
// «خرید بر اساس نیاز»: the need tags by group, as in the menus (owner, 2026-12-14).
Route::livewire('/needs', 'catalog::needs-index')->name('needs.index');

// Collections: the list and a collection's products (roadmap S14); /collections/popular is «محصولات محبوب».
Route::livewire('/collections', 'catalog::collection-index')->name('collections.index');
Route::livewire('/collections/{slug}', 'catalog::collection-page')->name('collections.show');

// Product page: simple until S13 builds the full page (roadmap B5).
// Every product for sale, without filters (owner, 2026-11-15: the 404 page's way back).
Route::livewire('/products', 'catalog::product-index')->name('products.index');
Route::livewire('/products/{slug}', 'catalog::product-page')->name('products.show');

// «تخفیف‌ها»: flash deals, discount tiers and «زودمصرف» (roadmap B5, S28).
Route::livewire('/deals', 'catalog::deals-page')->name('deals');

// The first short addresses (/b, /c, /p) keep working: permanent redirects to the new ones.
Route::permanentRedirect('/b', '/products');
Route::permanentRedirect('/b/{slug}', '/brands/{slug}');
Route::permanentRedirect('/c/{slug}', '/categories/{slug}');
// /p/ is also the product share link: a random code (never the id) that sends to the product page (owner, 2026-12-03).
Route::get('/p/{code}', ShortProductLinkController::class)->name('products.short');
