<?php

declare(strict_types=1);

namespace App\Modules\Seo\Http\Controllers;

use App\Modules\Catalog\Queries\LlmsTxtCatalog;
use App\Modules\Content\Models\Page;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * /llms.txt (owner, 2026-12-11): a plain map of the store for AI assistants and agents (the llmstxt.org format): what
 * Hutana is, then its shown categories, brands, need and ingredient tags, collections and service pages, each a link,
 * with the sitemap's visibility rules. Cached for an hour; the catalog changes slowly.
 */
final class LlmsTxtController
{
    public const string CACHE_KEY = 'seo:llms-txt';

    public function __invoke(LlmsTxtCatalog $catalog): Response
    {
        $body = Cache::remember(self::CACHE_KEY, now()->addHour(), fn (): string => $this->body($catalog));

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    private function body(LlmsTxtCatalog $catalog): string
    {
        $entries = $catalog->entries();
        $link = fn (array $entry): string => '- ['.$entry['name'].']('.$entry['url'].')';
        $section = fn (string $title, array $items): array => $items === [] ? [] : ['', '## '.$title, '', ...array_map($link, $items)];
        $pages = Page::query()->active()->get()->map(fn (Page $page): array => ['name' => $page->getTitle(), 'url' => $page->url()])->values()->all();

        return implode("\n", [
            '# هوتانا (Hutana)',
            '',
            '> هوتانا (hutana.ir) فروشگاه اینترنتی محصولات آرایشی، بهداشتی، مراقبت پوست و مو، مکمل‌ها و تجهیزات پزشکی در ایران است. قیمت‌ها به تومان است و خرید و پرداخت آنلاین انجام می‌شود.',
            '',
            'Hutana is an Iranian online store for cosmetics, personal care, skin and hair care, supplements and medical devices. The site is in Persian; prices are in toman. Product pages carry schema.org Product data with price and availability.',
            '',
            '## فروشگاه',
            '',
            '- [همهٔ کالاها]('.route('products.index').')',
            '- [دسته‌بندی‌ها]('.route('categories.index').')',
            '- [تخفیف‌ها و پیشنهادها]('.route('deals').')',
            '- [مشاوره با داروساز]('.route('pharmacist').')',
            '- [پرسش‌های متداول]('.route('faq').')',
            '- [تماس با ما]('.route('contact').')',
            ...$section('دسته‌بندی‌ها', $entries['categories']),
            ...$section('برندها', $entries['brands']),
            ...$section('نیاز و ترکیب (برچسب‌ها)', $entries['tags']),
            ...$section('کالکشن‌ها', $entries['collections']),
            ...$section('صفحه‌ها', $pages),
            '',
            '## Optional',
            '',
            '- [Sitemap]('.route('seo.sitemap').'): every product, category, brand, tag and collection address',
        ])."\n";
    }
}
