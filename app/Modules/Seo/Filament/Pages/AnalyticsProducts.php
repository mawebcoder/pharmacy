<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\AnalyticsPage;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsFormat;
use App\Modules\Seo\Support\AnalyticsGuide;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «محصولات و فروش»: each product, brand, category and product list seen, added to cart, checked out and bought in GA4,
 * with item revenue, and the orders GA4 recorded.
 */
final class AnalyticsProducts extends AnalyticsPage
{
    private const array KINDS = ['product' => 'محصول', 'brand' => 'برند', 'category' => 'دسته', 'list' => 'فهرست محصول', 'order' => 'سفارش'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'محصولات و فروش';

    protected static ?string $title = 'محصولات و فروش (گوگل آنالیتیکس)';

    protected static ?string $slug = 'marketing/analytics/products';

    protected function charts(): array
    {
        return [
            $this->chart('top_products', full: true),
            $this->chart('brands'),
            $this->chart('categories'),
            $this->chart('lists', full: true),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'products';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::products();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->products($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        $item = fn (string $kind, string $name, string $code, array $row): array => [
            'kind' => $kind,
            'name' => $name !== '' ? $name : 'نامشخص',
            'code' => $code,
            'viewed' => $row['itemsViewed'] ?? null,
            'carted' => $row['itemsAddedToCart'] ?? null,
            'checked_out' => $row['itemsCheckedOut'] ?? null,
            'purchased' => $row['itemsPurchased'] ?? null,
            'revenue' => $row['itemRevenue'] ?? $row['purchaseRevenue'] ?? null,
            'cart_rate' => isset($row['itemsViewed']) ? AnalyticsFormat::share((int) $row['itemsAddedToCart'], (int) $row['itemsViewed']) : null,
            'purchase_rate' => isset($row['itemsViewed']) ? AnalyticsFormat::share((int) $row['itemsPurchased'], (int) $row['itemsViewed']) : null,
        ];

        return [
            ...array_map(fn (array $row): array => $item('product', (string) $row['itemName'], (string) $row['itemId'], $row), $snapshot->dataset('products')),
            ...array_map(fn (array $row): array => $item('brand', (string) $row['itemBrand'], '', $row), $snapshot->dataset('brands')),
            ...array_map(fn (array $row): array => $item('category', (string) $row['itemCategory'], '', $row), $snapshot->dataset('categories')),
            ...array_map(fn (array $row): array => [...$item('list', (string) $row['itemListName'], '', []), 'viewed' => $row['itemsViewedInList'], 'carted' => null, 'list_clicks' => $row['itemsClickedInList'], 'purchase_rate' => AnalyticsFormat::share((int) $row['itemsClickedInList'], (int) $row['itemsViewedInList'])], $snapshot->dataset('lists')),
            ...array_map(fn (array $row): array => [...$item('order', (string) $row['transactionId'], (string) $row['transactionId'], []), 'purchased' => $row['itemsPurchased'], 'revenue' => $row['purchaseRevenue']], $snapshot->dataset('transactions')),
        ];
    }

    protected function filterRows(array $rows, array $filters): array
    {
        // Products until the filter is touched; a cleared filter shows every kind.
        $kind = array_key_exists('kind', $filters) ? ($filters['kind']['value'] ?? null) : 'product';

        return array_values(array_filter($rows, fn (array $row): bool => blank($kind) || $row['kind'] === $kind));
    }

    protected function searchableKeys(): array
    {
        return ['name', 'code'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('محصول، برند، دسته، فهرست و سفارش')
            ->description('برای هر محصول، برند و دسته: دیده‌شدن، افزودن به سبد، تسویه، خرید، درآمد (تومان) و دو نرخ «سبد ÷ دیده‌شدن» و «خرید ÷ دیده‌شدن». برای فهرست‌ها نمایش در فهرست و کلیک؛ برای سفارش‌ها شمارهٔ سفارش، تعداد کالا و مبلغ. پیش‌فرض محصول‌هاست؛ نوع را از فیلتر عوض کنید.')
            ->columns([
                TextColumn::make('name')->label('نام')->wrap(),
                TextColumn::make('code')->label('کد')->toggleable(),
                TextColumn::make('kind')->label('نوع')->badge()->formatStateUsing(fn (string $state): string => self::KINDS[$state] ?? $state)->toggleable(isToggledHiddenByDefault: true),
                $this->countColumn('viewed', 'دیده‌شدن'),
                $this->countColumn('carted', 'افزودن به سبد'),
                $this->countColumn('checked_out', 'تسویه', hidden: true),
                $this->countColumn('purchased', 'خرید'),
                $this->tomanColumn('revenue', 'درآمد (تومان)'),
                $this->rateColumn('cart_rate', 'سبد ÷ دیده‌شدن'),
                $this->rateColumn('purchase_rate', 'خرید یا کلیک ÷ دیده‌شدن'),
                $this->countColumn('list_clicks', 'کلیک از فهرست', hidden: true),
            ])
            ->filters([SelectFilter::make('kind')->label('نوع')->options(self::KINDS)->default('product')])
            ->defaultSort('viewed', 'desc');
    }
}
