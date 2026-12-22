<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages;

use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Actions\SaveShippingBox;
use App\Modules\Shipping\Data\ShippingBoxData;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\ShippingBoxResource;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Queries\BoxStock;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/**
 * A box's page (owner, 2026-12-22): its sizes and weights, its stock and latest purchase price under the title, and
 * below, its purchases («ثبت خرید») and stock log («اصلاح موجودی»).
 */
final class EditShippingBox extends EditRecord
{
    protected static string $resource = ShippingBoxResource::class;

    public function getSubheading(): string
    {
        $boxId = $this->box()->getId();
        $stock = app(BoxStock::class);
        $level = $stock->levels()[$boxId] ?? null;
        $price = $stock->latestPrices()[$boxId] ?? null;
        $threshold = app(StoreSettings::class)->lowBoxStockBelow();

        return implode(' · ', [
            $level === null ? 'موجودی: شمارش نشده' : 'موجودی: '.PersianDigits::toPersian((string) $level).' عدد'.($level < $threshold ? ' (کمتر از '.PersianDigits::toPersian((string) $threshold).'، کارتن بخرید)' : ''),
            $price === null ? 'آخرین قیمت خرید: ثبت نشده' : 'آخرین قیمت خرید: '.Toman::format($price),
        ]);
    }

    /**
     * Shows the new stock and price after a purchase or count in the lists below.
     */
    #[On('box-stock-changed')]
    public function refreshStock(): void {}

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var ShippingBox $record */
        return app(SaveShippingBox::class)(ShippingBoxData::fromArray($data), $record);
    }

    private function box(): ShippingBox
    {
        /** @var ShippingBox */
        return $this->getRecord();
    }
}
