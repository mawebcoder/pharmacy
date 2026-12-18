<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Forms;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Pricing\Actions\CalculateVariantPrice;
use App\Modules\Shared\Support\Toman;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * The box price calculator on the SKU forms (owner, 2026-12-18): the admin types the supplier's net price («خالص») and
 * a margin %, and the box price is filled with net + margin, rounded up to 1,000 toman. Neither is saved; only the box
 * price is. The box price stays read-only while it is empty, so it is calculated first; once it has a value the admin
 * can change it by hand.
 */
final class BoxPriceCalculatorFields
{
    public const string NET_PRICE = 'net_price';

    public const string MARGIN_PERCENT = 'margin_percent';

    /**
     * The net price and margin % inputs; $afterBoxPriceFilled runs after they fill the box price in (e.g. to refresh
     * the selling price from the discount %).
     *
     * @param  (Closure(Get, Set): mixed)|null  $afterBoxPriceFilled
     * @return list<TextInput>
     */
    public static function fields(?Closure $afterBoxPriceFilled = null): array
    {
        $fill = function (Get $get, Set $set) use ($afterBoxPriceFilled): void {
            if (self::fillBoxPrice($get, $set) && $afterBoxPriceFilled !== null) {
                $afterBoxPriceFilled($get, $set);
            }
        };

        return [
            TextInput::make(self::NET_PRICE)
                ->label('قیمت خالص')
                ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                ->dehydrated(false)
                ->live(onBlur: true)
                ->afterStateUpdated($fill)
                ->helperText('قیمت خالص لیست تأمین‌کننده؛ ذخیره نمی‌شود.'),
            TextInput::make(self::MARGIN_PERCENT)
                ->label('سود')
                ->numeric()
                ->minValue(0)
                ->maxValue(1000)
                ->suffix('٪')
                ->dehydrated(false)
                ->live(onBlur: true)
                ->afterStateUpdated($fill)
                ->helperText('قیمت روی جعبه = خالص + سود، گرد به بالا تا ۱٬۰۰۰ تومان؛ ذخیره نمی‌شود.'),
        ];
    }

    /**
     * Makes the box price input read-only while it is empty, so it is filled from the net price and margin first.
     */
    public static function lockUntilCalculated(TextInput $boxPrice): TextInput
    {
        return $boxPrice->readOnly(fn (Get $get): bool => blank($get(ProductVariant::COLUMN_OFFICIAL_PRICE)));
    }

    /**
     * Fills the box price (toman) from the typed net price and margin %; false while either is missing.
     */
    private static function fillBoxPrice(Get $get, Set $set): bool
    {
        $netPrice = Toman::rialFromInput($get(self::NET_PRICE));
        $margin = $get(self::MARGIN_PERCENT);

        if ($netPrice === null || $netPrice <= 0 || blank($margin) || ! is_numeric($margin) || (float) $margin < 0) {
            return false;
        }

        $set(ProductVariant::COLUMN_OFFICIAL_PRICE, Toman::fromRial(CalculateVariantPrice::boxPriceFromNet($netPrice, (float) $margin)));

        return true;
    }
}
